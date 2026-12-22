export default class TapCalibration {
    /**
     * The number of clicks played.
     *
     * @type {number}
     */
    static clickCount = 16

    /**
     * The clicks played before taps count.
     *
     * @type {number}
     */
    static warmUpCount = 4

    /**
     * The time between clicks in seconds.
     *
     * @type {number}
     */
    static interval = 0.6

    /**
     * The fewest counted taps that give a result.
     *
     * @type {number}
     */
    static minimumTaps = 6

    /**
     * The audio context playing the clicks.
     *
     * @type {AudioContext|null}
     */
    #context = null

    /**
     * The context times the clicks play at.
     *
     * @type {number[]}
     */
    #clickTimes = []

    /**
     * The context times of the taps.
     *
     * @type {number[]}
     */
    #tapTimes = []

    /**
     * The timer that ends the test after the last click.
     *
     * @type {number|null}
     */
    #endTimer = null

    /**
     * Whether the clicks are playing.
     *
     * @returns {boolean}
     */
    get isRunning() {
        return this.#context !== null
    }

    /**
     * Plays the clicks and calls back with the measured delay when they end.
     *
     * @param {Function} onFinish - called with the delay in milliseconds, or null when too few taps matched
     */
    async start(onFinish) {
        this.stop()
        this.#context = new AudioContext()
        await this.#context.resume()
        this.#tapTimes = []

        const firstClick = this.#context.currentTime + 0.5
        this.#clickTimes = Array.from({ length: TapCalibration.clickCount }, (item, index) => firstClick + index * TapCalibration.interval)
        this.#clickTimes.forEach((time, index) => this.#scheduleClick(time, index < TapCalibration.warmUpCount))

        const lastClick = this.#clickTimes[this.#clickTimes.length - 1]
        this.#endTimer = setTimeout(() => {
            const delay = this.#delayMs()
            this.stop()
            onFinish(delay)
        }, (lastClick - this.#context.currentTime + TapCalibration.interval) * 1000)
    }

    /**
     * Records a tap at the current audio time.
     */
    tap() {
        if (this.#context) {
            this.#tapTimes.push(this.#context.currentTime)
        }
    }

    /**
     * Stops the clicks without a result.
     */
    stop() {
        clearTimeout(this.#endTimer)
        this.#endTimer = null
        this.#context?.close()
        this.#context = null
    }

    /**
     * Schedules one click.
     *
     * @param {number} time - the context time of the click
     * @param {boolean} isWarmUp - whether the click comes before taps count
     */
    #scheduleClick(time, isWarmUp) {
        const oscillator = this.#context.createOscillator()
        const gain = this.#context.createGain()
        oscillator.frequency.value = isWarmUp ? 880 : 1320
        gain.gain.setValueAtTime(0, time)
        gain.gain.linearRampToValueAtTime(0.5, time + 0.002)
        gain.gain.exponentialRampToValueAtTime(0.001, time + 0.05)
        oscillator.connect(gain).connect(this.#context.destination)
        oscillator.start(time)
        oscillator.stop(time + 0.06)
    }

    /**
     * Returns the median delay of the taps that match a counted click.
     *
     * @returns {number|null}
     */
    #delayMs() {
        const window = TapCalibration.interval / 2
        const delays = this.#clickTimes.slice(TapCalibration.warmUpCount).flatMap((clickTime) => {
            const nearest = this.#tapTimes.reduce((best, tapTime) => Math.abs(tapTime - clickTime) < Math.abs(best - clickTime) ? tapTime : best, Infinity)

            return Math.abs(nearest - clickTime) < window ? [(nearest - clickTime) * 1000] : []
        }).sort((first, second) => first - second)

        if (delays.length < TapCalibration.minimumTaps) {
            return null
        }

        const middle = Math.floor(delays.length / 2)

        return Math.round(delays.length % 2 === 0 ? (delays[middle - 1] + delays[middle]) / 2 : delays[middle])
    }
}
