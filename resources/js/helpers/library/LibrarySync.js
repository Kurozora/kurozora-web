import LibraryCopyStorage from './LibraryCopyStorage'
import LibraryOutbox from './LibraryOutbox'
import LibraryPull from './LibraryPull'
import LibrarySyncProgress from './LibrarySyncProgress'
import LibrarySyncState from './LibrarySyncState'
import OwnLibraryCopies from './OwnLibraryCopies'

export default class LibrarySync {
    #lockName = 'library-sync'
    #outbox = new LibraryOutbox()
    #state = new LibrarySyncState()
    #copies = new OwnLibraryCopies(this, this.#state, this.#outbox)
    #channel = new BroadcastChannel('library-changes')
    #scheduleInterval = 600000
    #visibleInterval = 30000
    #backgroundDelay = 1000
    #retryDelay = 5000
    #maximumRetryDelay = 300000
    #failureCount = 0
    #timer = null

    /**
     * The newest version of the account this page heard of.
     *
     * @type {number}
     */
    #knownVersion = 0

    /**
     * The time the server was last asked for changes.
     *
     * @type {number}
     */
    #askedAt = 0

    /**
     * What the next round was asked to do.
     *
     * @type {?{isForced: boolean}}
     */
    #request = null

    /**
     * The round that is running.
     *
     * @type {?Promise}
     */
    #round = null

    /**
     * How far a sync is.
     *
     * @type {LibrarySyncProgress}
     */
    progress = new LibrarySyncProgress()

    #pull = new LibraryPull(this.#copies, this.#state, this.progress)

    constructor() {
        document.addEventListener('livewire:navigated', () => this.#connect())
        document.addEventListener('visibilitychange', () => this.#onVisibilityChange())
        document.addEventListener('livewire:init', () => {
            window.Livewire.on('library-updated', () => this.sync())
            window.Livewire.on('library-deleted', ({ kind }) => this.#onDeleted(kind))
        })
        window.addEventListener('online', () => this.sync({ isForced: true }))
        window.addEventListener('storage', ({ key }) => this.#onStorage(key))
        window.addEventListener('kurozora:connection-restored', () => this.sync())
        window.addEventListener('kurozora:state-changed', ({ detail }) => this.#noteVersion(detail.stateVersion))
        window.addEventListener('kurozora:library-import-progressed', ({ detail }) => this.progress.updateImport(detail.totalCount))
        window.addEventListener('kurozora:library-import-ended', () => {
            this.progress.endImport()
            this.sync()
        })
        this.#channel.addEventListener('message', ({ data }) => data.account === this.account && this.#copies.take(data))

        this.#openAccount()
    }

    // MARK: - Account
    get #page() {
        return document.querySelector('[data-library-sync]')
    }

    /**
     * The identifier of the signed-in account.
     *
     * @returns {string}
     */
    get account() {
        return this.#copies.account
    }

    /**
     * The time the libraries were last known to match the server.
     *
     * @returns {?number}
     */
    get syncedAt() {
        return this.account === '' ? null : this.#state.syncedAt
    }

    /**
     * The number of titles in each saved library by kind.
     *
     * @returns {Object}
     */
    get counts() {
        return Object.fromEntries(this.#copies.kinds.map((kind) => [kind, this.#state.library(kind)?.count ?? 0]))
    }

    /**
     * The number of each saved copy by kind.
     *
     * @returns {Object}
     */
    get revisions() {
        return Object.fromEntries(this.#copies.kinds.map((kind) => [kind, this.#copies.savedRevision(kind)]))
    }

    /**
     * Returns the copy of the own library of a kind.
     *
     * @param {number} kind
     * @returns {OwnLibraryCopy}
     */
    copy(kind) {
        return this.#copies.copy(kind)
    }

    /**
     * Starts over when the page belongs to another account or language.
     */
    #openAccount() {
        if (!this.#page || !navigator.onLine) {
            return
        }

        LibraryCopyStorage.forgetOthers()

        if (this.account === '') {
            this.#state.forget()
            this.#copies.forget()
        } else if (this.#state.connect(this.account, document.documentElement.lang)) {
            this.#copies.forget()
        }
    }

    #connect() {
        this.#openAccount()

        const page = this.#page

        if (!page || this.account === '') {
            return
        }

        const version = Number(page.dataset.librarySyncVersion)

        this.#knownVersion = Math.max(this.#knownVersion, version)

        if (this.#isComplete && version === this.#state.version) {
            this.#state.confirm(Math.min(Date.now(), Number(page.dataset.librarySyncTime) * 1000))
        }

        if (this.#copies.openKind === null) {
            this.#syncInBackground()
        }
    }

    /**
     * Sends waiting changes at once and syncs the rest once the page had time to load.
     */
    async #syncInBackground() {
        const isFirstLoad = !this.#isComplete

        if (await this.#copies.hasWaiting()) {
            this.sync()
        } else if (isFirstLoad ? !navigator.connection?.saveData : this.#isBehind) {
            this.#syncAfter(this.#backgroundDelay)
        }
    }

    // MARK: - Triggers
    #onVisibilityChange() {
        if (!document.hidden && Date.now() - this.#askedAt > this.#visibleInterval) {
            this.sync()
        }
    }

    /**
     * Takes over what another page of the browser synced.
     *
     * @param {?string} key
     */
    #onStorage(key) {
        if (key === LibrarySyncState.storageKey && this.account !== '') {
            this.#copies.restoreOutdated()
        }
    }

    /**
     * Forgets the waiting changes to a library that was deleted.
     *
     * @param {number} kind
     */
    async #onDeleted(kind) {
        await this.#outbox.clear(this.account, kind)
        await this.sync()
    }

    #noteVersion(version) {
        this.#knownVersion = Math.max(this.#knownVersion, version)

        if (this.#isBehind) {
            this.#run()
        }
    }

    /**
     * Whether the server has changes the libraries don't have yet.
     *
     * @returns {boolean}
     */
    get #isBehind() {
        return this.#knownVersion > this.#state.version
    }

    /**
     * Whether every library is saved.
     *
     * @returns {boolean}
     */
    get #isComplete() {
        return this.#copies.kinds.every((kind) => this.#state.library(kind) !== null)
    }

    get #needsSchedules() {
        return Date.now() - this.#state.schedulesAt > this.#scheduleInterval
    }

    #syncAfter(delay) {
        clearTimeout(this.#timer)
        this.#timer = setTimeout(() => this.sync(), delay)
    }

    // MARK: - Syncing
    /**
     * Syncs when the open library may be outdated.
     *
     * @param {number} kind
     * @returns {Promise}
     */
    async refresh(kind) {
        const isUpToDate = this.copy(kind).isLoaded && this.#isComplete && !this.#isBehind && !this.#needsSchedules

        if (!isUpToDate || await this.#copies.hasWaiting()) {
            await (this.#round ?? this.sync())
        }
    }

    /**
     * Sends the waiting changes and takes over the ones of the server.
     *
     * @param {Object} options
     * @returns {Promise}
     */
    sync({ isForced = false } = {}) {
        this.#request = { isForced: isForced || this.#request?.isForced === true }

        return this.#run()
    }

    #run() {
        if (this.account === '' || !navigator.onLine) {
            this.#request = null
            return Promise.resolve()
        }

        this.#round ??= this.#runRounds().finally(() => {
            this.#round = null

            if (this.#request !== null) {
                this.#run()
            }
        })

        return this.#round
    }

    async #runRounds() {
        clearTimeout(this.#timer)

        try {
            let isSettled = true

            while (isSettled && (this.#request !== null || this.#isBehind)) {
                const request = this.#request

                this.#request = null
                isSettled = await this.#lock(() => this.#perform(request))
            }

            this.#failureCount = 0
        } catch (error) {
            console.error('Syncing the library failed:', error)
            this.#syncAfter(Math.min(this.#retryDelay * 2 ** this.#failureCount, this.#maximumRetryDelay))
            this.#failureCount++
        }

        this.#request = null
    }

    /**
     * Runs work that no other page of the browser runs at the same time.
     *
     * @param {Function} work
     * @returns {Promise<*>}
     */
    #lock(work) {
        return navigator.locks ? navigator.locks.request(this.#lockName, work) : work()
    }

    /**
     * Runs a round and returns whether nothing is left to send.
     *
     * @param {?{isForced: boolean}} request
     * @returns {Promise<boolean>}
     */
    async #perform(request) {
        const isForced = request?.isForced === true
        const outcome = await this.#outbox.send(this.account, {
            isForced,
            onRefuse: (kind) => this.#state.expireLibrary(kind),
        })
        const waiting = await this.#outbox.waiting(this.account)
        const isSettled = waiting.length === 0
        const holdsPull = waiting.some(({ attempts }) => attempts < LibraryOutbox.maximumAttempts)

        this.#present(outcome)

        if (!isSettled) {
            this.#syncAfter(Math.max(this.#backgroundDelay, this.#outbox.delay))
        }

        // Only a library that was never loaded doesn't wait for the own changes.
        if ((!holdsPull || !this.#isComplete) && (request !== null || outcome.hasSent || this.#isBehind)) {
            await this.#takeOver(isForced || this.#needsSchedules)
        }

        return isSettled
    }

    #present({ alerts, hasRated }) {
        for (const alert of alerts) {
            window.dispatchEvent(new CustomEvent('present-alert', { detail: alert }))
        }

        if (hasRated) {
            window.dispatchEvent(new CustomEvent('present-notice', { detail: { kind: 'rated' } }))
        }
    }

    /**
     * Takes over the changes of the server and tells the page about them.
     *
     * @param {boolean} includesSchedules
     */
    async #takeOver(includesSchedules) {
        const knownVersion = this.#knownVersion

        this.#askedAt = Date.now()
        this.progress.begin()

        try {
            const version = await this.#pull.run(includesSchedules)
            const hasChanges = version !== this.#state.version

            this.#state.finish(version, includesSchedules)

            if (this.#knownVersion === knownVersion) {
                this.#knownVersion = version
            }

            if (hasChanges) {
                window.dispatchEvent(new CustomEvent('kurozora:library-synced'))
            }

            window.dispatchEvent(new CustomEvent('kurozora:library-server-reached'))
        } finally {
            this.progress.end()
        }
    }

    // MARK: - Own changes
    /**
     * Changes titles of the own library.
     *
     * @param {number} change
     * @param {number} kind
     * @param {string[]} slugs
     * @param {*} value
     */
    async change(change, kind, slugs, value = null) {
        if (slugs.length === 0) {
            return
        }

        const operation = { account: this.account, change, kind, slugs, value, time: Date.now() / 1000 }

        this.#copies.take(operation)

        try {
            await this.#outbox.add(this.account, operation)
        } catch (error) {
            console.error('Saving a library change failed:', error)
            await this.#takeBack(operation)
            return
        }

        this.#channel.postMessage(operation)
        this.#sendLater()

        if (!navigator.onLine) {
            await this.#lock(() => this.#keepChanges(kind))
        }

        await this.sync()
    }

    /**
     * Whether a change to a title waits to be sent.
     *
     * @param {number} kind
     * @param {string} slug
     * @returns {Promise<boolean>}
     */
    async isWaiting(kind, slug) {
        try {
            return (await this.#outbox.waiting(this.account)).some((operation) => operation.kind === kind && operation.slug === slug)
        } catch (error) {
            console.error('Reading the waiting library changes failed:', error)
            return false
        }
    }

    /**
     * Shows titles as they were before a change that couldn't be saved.
     *
     * @param {Object} operation
     */
    async #takeBack({ kind, slugs }) {
        const copy = this.copy(kind)

        if (copy.isLoaded) {
            await copy.restore(true)
            this.#copies.announce(kind, new Set(slugs))
        }

        window.dispatchEvent(new CustomEvent('present-alert', { detail: JSON.parse(this.#page.dataset.librarySyncLabels).failure }))
        this.#state.expireLibrary(kind)
        await this.sync()
    }

    /**
     * Saves a library with the changes that wait to be sent.
     *
     * @param {number} kind
     */
    async #keepChanges(kind) {
        const copy = await this.#copies.current(kind)

        if (copy.isLoaded) {
            await this.#copies.save(copy, this.#state.library(kind)?.count ?? copy.total)
        }
    }

    /**
     * Asks the browser to send the changes even after the page closes.
     */
    async #sendLater() {
        try {
            const registration = await navigator.serviceWorker?.getRegistration()

            await registration?.sync?.register(this.#lockName)
        } catch (error) {
            console.error('Sending the library changes later isn\'t possible:', error)
        }
    }
}
