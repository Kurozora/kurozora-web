import Solar from '../solar'

export default class AppearanceManager {
    localStorageKey = 'appearance'

    #settings
    #timer = null
    #locating = null
    #dynamicSchedule = null
    #darkScheme = window.matchMedia('(prefers-color-scheme: dark)')
    #defaultState = {
        option: 'light',
        automatic: false,
        dynamic: false,
        trueBlack: false,
        schedule: 'system',
        lightStart: '07:00',
        darkStart: '19:00',
        coordinate: null,
    }

    constructor(settings) {
        this.#settings = settings

        this.#darkScheme.addEventListener('change', () => this.check())
        document.addEventListener('visibilitychange', () => {
            if (document.visibilityState === 'visible') {
                this.check()
            }
        })
    }

    /**
     * The appearance settings with their defaults filled in.
     *
     * @returns {object}
     */
    get state() {
        return { ...this.#defaultState, ...(this.#settings.value(this.localStorageKey) ?? {}) }
    }

    /**
     * The slot whose theme is in use.
     *
     * @returns {string}
     */
    get activeSlot() {
        const state = this.state

        if (state.dynamic && state.coordinate !== null) {
            return this.#dynamicStage(new Date(), state.coordinate)
        }

        if (!state.automatic) {
            return state.option
        }

        return this.isNighttime() ? 'dark' : 'light'
    }

    /**
     * Returns whether the selected schedule is currently in nighttime.
     *
     * @returns {boolean}
     */
    isNighttime() {
        const state = this.state

        switch (state.schedule) {
            case 'sunset':
                return state.coordinate !== null && Solar.isNighttime(new Date(), state.coordinate.latitude, state.coordinate.longitude)
            case 'custom':
                return !this.#isWithin(this.#minutes(new Date()), this.#parseTime(state.lightStart), this.#parseTime(state.darkStart))
            default:
                return this.#darkScheme.matches
        }
    }

    /**
     * Returns when each Dynamic stage starts today.
     *
     * @returns {Object<string, Date>}
     */
    stageStarts() {
        const coordinate = this.state.coordinate

        return coordinate === null ? {} : this.#schedule(new Date(), coordinate).stageStarts
    }

    /**
     * Saves the given appearance settings.
     *
     * @param {object} changes
     */
    update(changes) {
        this.#settings.save(this.localStorageKey, { ...this.state, ...changes })
        this.check()
        window.dispatchEvent(new CustomEvent('appearance-changed'))
    }

    /**
     * Applies the theme of the active slot and waits for the next change of the schedule.
     */
    check() {
        clearTimeout(this.#timer)
        this.#timer = null

        const state = this.state

        if (!state.dynamic && !state.automatic) {
            return
        }

        const usesSun = state.dynamic || state.schedule === 'sunset'

        if (usesSun && !this.#hasCurrentCoordinate(state)) {
            this.locate({ asks: false })
            return
        }

        const slot = this.activeSlot

        if (!state.dynamic && state.option !== slot) {
            this.#settings.save(this.localStorageKey, { ...state, option: slot })
            window.dispatchEvent(new CustomEvent('appearance-changed'))
        }

        this.#settings.applySlot(slot)

        const nextChange = this.#nextChange(state)

        if (nextChange !== null) {
            this.#timer = setTimeout(() => this.check(), Math.min(Math.max(nextChange - Date.now(), 0) + 1000, 3600000))
        }
    }

    /**
     * Finds the coordinate used for the sun.
     *
     * @param {{asks: boolean}} options
     * @returns {Promise<void>}
     */
    locate({ asks = true } = {}) {
        this.#locating ??= this.#findCoordinate(asks, this.state.coordinate).then((coordinate) => {
            this.#locating = null
            this.update({ coordinate })
        })

        return this.#locating
    }

    async #findCoordinate(asks, previousCoordinate) {
        const permission = await navigator.permissions?.query({ name: 'geolocation' }).catch(() => null)

        if (navigator.geolocation && (asks || permission?.state === 'granted')) {
            const position = await new Promise((resolve) => {
                navigator.geolocation.getCurrentPosition(resolve, () => resolve(null), { enableHighAccuracy: false, maximumAge: 86400000, timeout: 15000 })
            })

            if (position !== null) {
                return {
                    latitude: Math.round(position.coords.latitude * 10) / 10,
                    longitude: Math.round(position.coords.longitude * 10) / 10,
                    source: 'location',
                    locatedAt: Date.now(),
                }
            }
        }

        if (!asks && previousCoordinate?.source === 'location' && permission?.state !== 'denied') {
            return { ...previousCoordinate, locatedAt: Date.now() }
        }

        const timeZone = Intl.DateTimeFormat().resolvedOptions().timeZone
        const { default: coordinates } = await import('./time-zone-coordinates.json')
        const [latitude, longitude] = coordinates[timeZone] ?? [0, -new Date().getTimezoneOffset() / 4]

        return { latitude, longitude, source: 'timeZone', timeZone }
    }

    #hasCurrentCoordinate(state) {
        const coordinate = state.coordinate

        if (coordinate === null) {
            return false
        }

        if (coordinate.source === 'timeZone') {
            return coordinate.timeZone === Intl.DateTimeFormat().resolvedOptions().timeZone
        }

        return Date.now() - (coordinate.locatedAt ?? 0) < 86400000 || this.#locating !== null
    }

    #schedule(date, coordinate) {
        const day = new Date(date)
        day.setHours(0, 0, 0, 0)

        const cached = this.#dynamicSchedule
        if (cached && cached.day === day.getTime() && cached.latitude === coordinate.latitude && cached.longitude === coordinate.longitude) {
            return cached
        }

        const samples = Array.from({ length: 721 }, (_, index) => {
            const moment = new Date(day.getTime() + index * 120000)
            return { moment, altitude: Solar.altitude(moment, coordinate.latitude, coordinate.longitude) }
        })
        const peak = samples.reduce((highest, sample) => (sample.altitude > highest.altitude ? sample : highest), samples[0])
        const stageStarts = {}
        let previousStage = this.#stage(samples[0].altitude, samples[0].moment < peak.moment, peak.altitude)

        for (const sample of samples.slice(1)) {
            const stage = this.#stage(sample.altitude, sample.moment < peak.moment, peak.altitude)

            if (stage !== previousStage && stageStarts[stage] === undefined) {
                stageStarts[stage] = sample.moment
            }

            previousStage = stage
        }

        this.#dynamicSchedule = {
            day: day.getTime(),
            latitude: coordinate.latitude,
            longitude: coordinate.longitude,
            peakAltitude: peak.altitude,
            solarNoon: peak.moment,
            stageStarts,
        }

        return this.#dynamicSchedule
    }

    #dynamicStage(date, coordinate) {
        const schedule = this.#schedule(date, coordinate)
        const altitude = Solar.altitude(date, coordinate.latitude, coordinate.longitude)

        return this.#stage(altitude, date < schedule.solarNoon, schedule.peakAltitude)
    }

    #stage(altitude, isRising, peakAltitude) {
        if (altitude < -6) {
            return 'night'
        } else if (altitude < 0) {
            return isRising ? 'dawn' : 'dusk'
        } else if (altitude >= peakAltitude / 2) {
            return 'midday'
        } else if (isRising) {
            return 'morning'
        }

        return altitude < Math.min(6, peakAltitude / 4) ? 'goldenHour' : 'afternoon'
    }

    #nextChange(state) {
        const now = new Date()

        if (state.dynamic) {
            const tomorrow = new Date(now.getTime() + 86400000)
            const moments = [now, tomorrow].flatMap((date) => Object.values(this.#schedule(date, state.coordinate).stageStarts))

            this.#schedule(now, state.coordinate)

            return moments.filter((moment) => moment > now).sort((first, second) => first - second)[0] ?? null
        }

        switch (state.schedule) {
            case 'sunset': {
                const { latitude, longitude } = state.coordinate
                const isNighttime = Solar.isNighttime(now, latitude, longitude)

                for (let index = 1; index <= 1440; index++) {
                    const moment = new Date(now.getTime() + index * 120000)

                    if (Solar.isNighttime(moment, latitude, longitude) !== isNighttime) {
                        return moment
                    }
                }

                return null
            }
            case 'custom': {
                const moments = [state.lightStart, state.darkStart].map((time) => {
                    const moment = new Date(now)
                    const minutes = this.#parseTime(time)
                    moment.setHours(Math.floor(minutes / 60), minutes % 60, 0, 0)

                    if (moment <= now) {
                        moment.setDate(moment.getDate() + 1)
                    }

                    return moment
                })

                return moments.sort((first, second) => first - second)[0]
            }
            default:
                return null
        }
    }

    #isWithin(minutes, start, end) {
        return start <= end ? minutes >= start && minutes < end : minutes >= start || minutes < end
    }

    #minutes(date) {
        return date.getHours() * 60 + date.getMinutes()
    }

    #parseTime(time) {
        const [hours, minutes] = String(time).split(':').map(Number)
        return (hours || 0) * 60 + (minutes || 0)
    }
}
