export default class Playback {
    /**
     * How long playing a range may take to begin before it gives up, in milliseconds.
     *
     * @type {number}
     */
    static #rangeStartGraceMs = 2000

    /**
     * The time a playing range stops at, or null when none plays.
     *
     * @type {number|null}
     */
    #rangeEndMs = null

    /**
     * When the playing range began, in milliseconds.
     *
     * @type {number}
     */
    #rangeStartedAt = 0

    /**
     * The range watcher's animation frame handle.
     *
     * @type {number}
     */
    #rangeFrame = 0

    /**
     * The functions told about every change.
     *
     * @type {Set<Function>}
     */
    #listeners = new Set()

    /**
     * Whether audio is loaded and can play.
     *
     * @returns {boolean}
     */
    get isReady() {
        return false
    }

    /**
     * Whether audio is playing.
     *
     * @returns {boolean}
     */
    get isPlaying() {
        return false
    }

    /**
     * The length of the audio in milliseconds, when known.
     *
     * @returns {number|null}
     */
    get durationMs() {
        return null
    }

    /**
     * Whether the playback speed can change.
     *
     * @returns {boolean}
     */
    get canChangeRate() {
        return false
    }

    /**
     * The playback position in milliseconds.
     *
     * @returns {number}
     */
    positionMs() {
        return 0
    }

    /**
     * Starts or resumes playing.
     *
     * @returns {Promise<void>}
     */
    async play() {
    }

    /**
     * Pauses playing.
     */
    pause() {
    }

    /**
     * Moves the playback position.
     *
     * @param {number} milliseconds - the new position
     *
     * @returns {Promise<void>}
     */
    async seek(milliseconds) {
    }

    /**
     * Starts playing from the time.
     *
     * @param {number} milliseconds - where to start
     *
     * @returns {Promise<void>}
     */
    async playFrom(milliseconds) {
        await this.seek(milliseconds)
        await this.play()
    }

    /**
     * Calls the function whenever playback changes.
     *
     * @param {Function} listener - the function to call
     */
    onChange(listener) {
        this.#listeners.add(listener)
    }

    /**
     * Tells the listeners that playback changed.
     */
    notify() {
        this.#listeners.forEach((listener) => listener())
    }

    /**
     * Plays from the start time and stops at the end time.
     *
     * @param {number} startMs - where to start
     * @param {number|null} endMs - where to stop, or null to play on
     *
     * @returns {Promise<void>}
     */
    async playRange(startMs, endMs = null) {
        this.stopRange()
        await this.playFrom(Math.max(0, startMs))

        if (endMs === null) {
            return
        }

        this.#rangeEndMs = endMs
        this.#rangeStartedAt = performance.now()
        this.#watchRange()
    }

    /**
     * Stops watching for the end of a playing range.
     */
    stopRange() {
        this.#rangeEndMs = null
        cancelAnimationFrame(this.#rangeFrame)
    }

    /**
     * Pauses playing and stops the playing range.
     */
    stop() {
        this.stopRange()
        this.pause()
    }

    /**
     * Plays or pauses.
     *
     * @returns {Promise<void>}
     */
    async toggle() {
        this.stopRange()

        if (this.isPlaying) {
            this.pause()
        } else {
            await this.play()
        }
    }

    /**
     * Pauses once the playing range reaches its end.
     */
    #watchRange() {
        cancelAnimationFrame(this.#rangeFrame)

        const tick = () => {
            if (this.#rangeEndMs === null) {
                return
            }

            const hasStarted = this.isPlaying || performance.now() - this.#rangeStartedAt > Playback.#rangeStartGraceMs

            if (this.positionMs() >= this.#rangeEndMs || (hasStarted && !this.isPlaying)) {
                if (this.isPlaying) {
                    this.pause()
                }

                this.#rangeEndMs = null
                this.notify()
                return
            }

            this.#rangeFrame = requestAnimationFrame(tick)
        }

        this.#rangeFrame = requestAnimationFrame(tick)
    }
}
