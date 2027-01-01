export default class LibrarySyncState {
    /**
     * The key the browser stores the state under.
     *
     * @type {string}
     */
    static storageKey = 'librarySync'

    #lifetime = 86400000

    get #values() {
        try {
            return JSON.parse(localStorage.getItem(LibrarySyncState.storageKey)) ?? {}
        } catch {
            return {}
        }
    }

    #save(values) {
        try {
            localStorage.setItem(LibrarySyncState.storageKey, JSON.stringify({ ...this.#values, ...values }))
        } catch (error) {
            console.error('Saving the state of the library failed:', error)
        }
    }

    /**
     * The version of the account the libraries are at.
     *
     * @returns {number}
     */
    get version() {
        return this.#values.version ?? 0
    }

    /**
     * The time the libraries were last known to match the server.
     *
     * @returns {?number}
     */
    get syncedAt() {
        return this.#values.syncedAt ?? null
    }

    /**
     * The time the upcoming releases were last loaded.
     *
     * @returns {number}
     */
    get schedulesAt() {
        return this.#values.schedulesAt ?? 0
    }

    /**
     * Prepares the state for an account and returns whether it started over.
     *
     * @param {string} account
     * @param {string} language
     * @returns {boolean}
     */
    connect(account, language) {
        const values = this.#values

        if (values.account === account && values.language === language) {
            return false
        }

        this.forget()
        this.#save({ account, language })

        return true
    }

    forget() {
        localStorage.removeItem(LibrarySyncState.storageKey)
    }

    /**
     * Notes a time at which the libraries matched the server.
     *
     * @param {number} time
     */
    confirm(time) {
        this.#save({ syncedAt: Math.max(this.syncedAt ?? 0, time) })
    }

    /**
     * Notes the version the libraries were synced to.
     *
     * @param {number} version
     * @param {boolean} includesSchedules
     */
    finish(version, includesSchedules) {
        const now = Date.now()

        this.#save({ version, syncedAt: now, ...(includesSchedules ? { schedulesAt: now } : {}) })
    }

    // MARK: - Libraries
    /**
     * Returns what is known about the saved library of a kind.
     *
     * @param {number} kind
     * @returns {?Object}
     */
    library(kind) {
        const library = this.#values.libraries?.[kind]

        return library && Date.now() - library.loadedAt < this.#lifetime ? library : null
    }

    /**
     * Returns the number of the saved copy of a kind.
     *
     * @param {number} kind
     * @returns {number}
     */
    revision(kind) {
        return this.#values.libraries?.[kind]?.revision ?? 0
    }

    /**
     * Saves values about the library of a kind.
     *
     * @param {number} kind
     * @param {Object} values
     */
    saveLibrary(kind, values) {
        const { libraries = {} } = this.#values

        this.#save({ libraries: { ...libraries, [kind]: { ...libraries[kind], ...values } } })
    }

    /**
     * Lets the library of a kind load from the start.
     *
     * @param {number} kind
     */
    expireLibrary(kind) {
        this.saveLibrary(kind, { loadedAt: 0 })
    }
}
