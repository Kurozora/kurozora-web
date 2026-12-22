import Playback from './playback'

export default class MusicKitPlayback extends Playback {
    /**
     * The Apple Music ID of the song to play.
     *
     * @type {string}
     */
    #songID = ''

    /**
     * The reported playback time anchoring the position estimate, in seconds.
     *
     * @type {number}
     */
    #anchorReported = -1

    /**
     * The wall-clock time captured with the anchor, in milliseconds.
     *
     * @type {number}
     */
    #anchorWall = 0

    /**
     * The MusicKit instance the events are bound to.
     *
     * @type {Object|null}
     */
    #boundMusic = null

    /**
     * The shared MusicKit instance.
     *
     * @returns {Object|null}
     */
    get #music() {
        const music = window.musicManager?.shared ?? null

        if (music && music !== this.#boundMusic) {
            this.#boundMusic = music

            for (const eventName of ['playbackStateDidChange', 'nowPlayingItemDidChange', 'playbackDurationDidChange', 'authorizationStatusDidChange']) {
                music.addEventListener(eventName, () => this.notify())
            }
        }

        return music
    }

    /**
     * Whether MusicKit is configured.
     *
     * @returns {boolean}
     */
    get isAvailable() {
        return this.#music !== null
    }

    /**
     * Whether the listener connected Apple Music.
     *
     * @returns {boolean}
     */
    get isAuthorized() {
        return window.musicManager?.isAuthorized ?? false
    }

    /**
     * The Apple Music ID of the song to play.
     *
     * @returns {string}
     */
    get songID() {
        return this.#songID
    }

    /**
     * Picks the song to play.
     *
     * @param {string} songID - the Apple Music ID
     */
    set songID(songID) {
        if (this.#songID !== songID && this.#isCurrent) {
            this.stop()
        }

        this.#songID = songID || ''
        this.notify()
    }

    /**
     * Whether the song is the one loaded in the player.
     *
     * @returns {boolean}
     */
    get #isCurrent() {
        return this.#songID !== '' && this.#music?.nowPlayingItem?.id === this.#songID
    }

    /**
     * Whether audio is loaded and can play.
     *
     * @returns {boolean}
     */
    get isReady() {
        return this.#music !== null && this.#songID !== ''
    }

    /**
     * Whether audio is playing.
     *
     * @returns {boolean}
     */
    get isPlaying() {
        return this.#isCurrent && this.#music.playbackState === window.MusicKit?.PlaybackStates?.playing
    }

    /**
     * Whether only a short preview of the song plays.
     *
     * @returns {boolean}
     */
    get isPreview() {
        return this.#music?.previewOnly === true || (this.#isCurrent && !this.isAuthorized)
    }

    /**
     * The length of the audio in milliseconds, when known.
     *
     * @returns {number|null}
     */
    get durationMs() {
        const seconds = this.#isCurrent ? Number(this.#music.currentPlaybackDuration) : 0

        return seconds > 0 ? Math.round(seconds * 1000) : null
    }

    /**
     * The storefront the listener searches in.
     *
     * @returns {string}
     */
    get storefront() {
        return this.#music?.storefrontCountryCode || this.#music?.storefrontId || ''
    }

    /**
     * The playback position in milliseconds.
     *
     * @returns {number}
     */
    positionMs() {
        if (!this.#isCurrent) {
            this.#anchorReported = -1
            return 0
        }

        const reported = Number(this.#music.currentPlaybackTime) || 0
        const now = performance.now()

        if (reported !== this.#anchorReported) {
            this.#anchorReported = reported
            this.#anchorWall = now
        }

        const seconds = this.isPlaying ? reported + (now - this.#anchorWall) / 1000 : reported

        return Math.round(seconds * 1000)
    }

    /**
     * Starts or resumes playing.
     *
     * @returns {Promise<void>}
     */
    async play() {
        if (!this.isReady) {
            return
        }

        if (!this.#isCurrent) {
            await this.#music.setQueue({ songs: [this.#songID] })
        }

        await this.#music.play()
    }

    /**
     * Pauses playing.
     */
    pause() {
        if (this.#isCurrent) {
            this.#music.pause()
        }
    }

    /**
     * Moves the playback position.
     *
     * @param {number} milliseconds - the new position
     *
     * @returns {Promise<void>}
     */
    async seek(milliseconds) {
        if (!this.isReady) {
            return
        }

        if (!this.#isCurrent) {
            await this.play()
        }

        this.#anchorReported = -1
        await this.#music.seekToTime(Math.max(0, milliseconds) / 1000)
    }

    /**
     * Starts playing from the time.
     *
     * @param {number} milliseconds - where to start
     *
     * @returns {Promise<void>}
     */
    async playFrom(milliseconds) {
        await this.play()
        await this.seek(milliseconds)
    }

    /**
     * Searches Apple Music for songs.
     *
     * @param {string} term - what to search for
     *
     * @returns {Promise<Object[]>}
     */
    async search(term) {
        const response = await this.#music.api.music('/v1/catalog/{{storefrontId}}/search', {
            term,
            types: ['songs'],
            limit: 25,
        })

        return response?.data?.results?.songs?.data ?? []
    }

    /**
     * Returns a song in Apple Music.
     *
     * @param {string} songID - the Apple Music ID
     *
     * @returns {Promise<Object|null>}
     */
    async song(songID) {
        const response = await this.#music.api.music('/v1/catalog/{{storefrontId}}/songs/' + encodeURIComponent(songID))

        return response?.data?.data?.[0] ?? null
    }
}
