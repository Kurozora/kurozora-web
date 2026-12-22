import Playback from './playback'

export default class FilePlayback extends Playback {
    /**
     * The element playing the file.
     *
     * @type {HTMLAudioElement}
     */
    #audio = new Audio()

    /**
     * The address of the file in memory, or null when none is loaded.
     *
     * @type {string|null}
     */
    #fileURL = null

    /**
     * The name of the loaded file.
     *
     * @type {string}
     */
    #fileName = ''

    constructor() {
        super()

        this.#audio.preload = 'auto'

        for (const eventName of ['play', 'pause', 'seeked', 'durationchange', 'ratechange', 'ended', 'loadedmetadata', 'emptied']) {
            this.#audio.addEventListener(eventName, () => this.notify())
        }
    }

    /**
     * The name of the loaded file.
     *
     * @returns {string}
     */
    get fileName() {
        return this.#fileName
    }

    /**
     * Whether audio is loaded and can play.
     *
     * @returns {boolean}
     */
    get isReady() {
        return this.#fileURL !== null && this.#audio.readyState >= HTMLMediaElement.HAVE_METADATA
    }

    /**
     * Whether audio is playing.
     *
     * @returns {boolean}
     */
    get isPlaying() {
        return !this.#audio.paused && !this.#audio.ended
    }

    /**
     * The length of the audio in milliseconds, when known.
     *
     * @returns {number|null}
     */
    get durationMs() {
        return Number.isFinite(this.#audio.duration) ? Math.round(this.#audio.duration * 1000) : null
    }

    /**
     * Whether the playback speed can change.
     *
     * @returns {boolean}
     */
    get canChangeRate() {
        return true
    }

    /**
     * Changes the playback speed without changing the pitch.
     *
     * @param {number} rate - the speed, where 1 is normal
     */
    set rate(rate) {
        this.#audio.preservesPitch = true
        this.#audio.playbackRate = rate
    }

    /**
     * Loads a file from the device into memory.
     *
     * @param {File} file - the picked file
     *
     * @returns {Promise<void>}
     */
    async load(file) {
        this.unload()
        this.#fileURL = URL.createObjectURL(file)
        this.#fileName = file.name

        await new Promise((resolve, reject) => {
            this.#audio.addEventListener('loadedmetadata', resolve, { once: true })
            this.#audio.addEventListener('error', () => reject(new Error('The file can’t be played.')), { once: true })
            this.#audio.src = this.#fileURL
        }).catch((error) => {
            this.unload()
            throw error
        })
    }

    /**
     * Releases the loaded file.
     */
    unload() {
        this.stop()

        if (this.#fileURL !== null) {
            this.#audio.removeAttribute('src')
            this.#audio.load()
            URL.revokeObjectURL(this.#fileURL)
        }

        this.#fileURL = null
        this.#fileName = ''
    }

    /**
     * The playback position in milliseconds.
     *
     * @returns {number}
     */
    positionMs() {
        return Math.round(this.#audio.currentTime * 1000)
    }

    /**
     * Starts or resumes playing.
     *
     * @returns {Promise<void>}
     */
    async play() {
        if (this.isReady) {
            await this.#audio.play()
        }
    }

    /**
     * Pauses playing.
     */
    pause() {
        this.#audio.pause()
    }

    /**
     * Moves the playback position.
     *
     * @param {number} milliseconds - the new position
     *
     * @returns {Promise<void>}
     */
    async seek(milliseconds) {
        if (this.isReady) {
            this.#audio.currentTime = Math.max(0, milliseconds) / 1000
        }
    }
}
