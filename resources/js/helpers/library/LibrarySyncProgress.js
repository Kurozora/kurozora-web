export default class LibrarySyncProgress {
    #activeCount = 0
    #appliedCount = 0
    #importTimer = null
    #importTimeout = 60000

    /**
     * The number of titles a sync loads, or null when it isn't known.
     *
     * @type {?number}
     */
    #loadedTotal = null

    /**
     * The number of titles an import adds, or null without an import.
     *
     * @type {?number}
     */
    #importTotal = null

    /**
     * Whether the library is being synced.
     *
     * @returns {boolean}
     */
    get isSyncing() {
        return this.#activeCount > 0 || this.#importTotal !== null
    }

    /**
     * The number of titles being synced, or null when it isn't known.
     *
     * @returns {?number}
     */
    get expectedCount() {
        return this.#loadedTotal === null && this.#importTotal === null
            ? null
            : (this.#loadedTotal ?? 0) + (this.#importTotal ?? 0)
    }

    /**
     * The number of titles a sync shows.
     *
     * @returns {number}
     */
    get count() {
        return this.expectedCount ?? this.#appliedCount
    }

    begin() {
        this.#activeCount++
        this.#dispatch()
    }

    /**
     * Notes how many titles a sync loaded and how many it will load.
     *
     * @param {number} appliedCount
     * @param {?number} expectedCount
     */
    update(appliedCount, expectedCount) {
        this.#appliedCount = appliedCount
        this.#loadedTotal = expectedCount
        this.#dispatch()
    }

    end() {
        this.#activeCount--

        if (this.#activeCount === 0) {
            this.#appliedCount = 0
            this.#loadedTotal = null
        }

        this.#dispatch()
    }

    // MARK: - Importing
    /**
     * Notes how many titles an import on the server adds.
     *
     * @param {number} totalCount
     */
    updateImport(totalCount) {
        clearTimeout(this.#importTimer)
        this.#importTimer = setTimeout(() => this.endImport(), this.#importTimeout)
        this.#importTotal = totalCount
        this.#dispatch()
    }

    endImport() {
        clearTimeout(this.#importTimer)

        if (this.#importTotal !== null) {
            this.#importTotal = null
            this.#dispatch()
        }
    }

    #dispatch() {
        window.dispatchEvent(new CustomEvent('kurozora:library-sync-progressed'))
    }
}
