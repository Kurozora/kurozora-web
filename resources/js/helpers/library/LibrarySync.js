import LibraryCopyStorage from './LibraryCopyStorage'
import LibraryOutbox from './LibraryOutbox'
import LibrarySyncProgress from './LibrarySyncProgress'
import LibrarySyncState from './LibrarySyncState'
import OwnLibraryCopy from './OwnLibraryCopy'

export default class LibrarySync {
    #address = '/me/library/sync'
    #lockName = 'library-sync'
    #outbox = new LibraryOutbox()
    #state = new LibrarySyncState()
    #channel = new BroadcastChannel('library-changes')
    #copies = new Map()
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

    constructor() {
        document.addEventListener('livewire:navigated', () => this.#connect())
        document.addEventListener('visibilitychange', () => this.#onVisibilityChange())
        document.addEventListener('click', (event) => this.#onClick(event))
        document.addEventListener('livewire:init', () => {
            window.Livewire.on('library-updated', () => this.sync())
        })
        window.addEventListener('online', () => this.sync({ isForced: true }))
        window.addEventListener('storage', (event) => this.#onStorage(event))
        window.addEventListener('kurozora:connection-restored', () => this.sync())
        window.addEventListener('kurozora:state-changed', ({ detail }) => this.#noteVersion(detail.stateVersion))
        window.addEventListener('kurozora:library-import-progressed', ({ detail }) => this.progress.updateImport(detail.totalCount))
        window.addEventListener('kurozora:library-import-ended', () => {
            this.progress.endImport()
            this.sync()
        })
        this.#channel.addEventListener('message', ({ data }) => data.account === this.account && this.#take(data))

        this.#openAccount()
    }

    // MARK: - Account
    get #page() {
        return document.querySelector('[data-library-sync]')
    }

    /**
     * The slug of the signed-in account.
     *
     * @returns {string}
     */
    get account() {
        return LibraryCopyStorage.account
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
     * The addresses of the libraries by kind.
     *
     * @returns {Object}
     */
    get #addresses() {
        return JSON.parse(this.#page?.dataset.librarySyncAddresses ?? '{}')
    }

    get #kinds() {
        return Object.keys(this.#addresses).map(Number)
    }

    /**
     * The number of titles in each saved library by kind.
     *
     * @returns {Object}
     */
    get counts() {
        return Object.fromEntries(this.#kinds.map((kind) => [kind, this.#state.library(kind)?.count ?? 0]))
    }

    /**
     * The number of each saved copy by kind.
     *
     * @returns {Object}
     */
    get revisions() {
        return Object.fromEntries(this.#kinds.map((kind) => [kind, this.savedRevision(kind)]))
    }

    /**
     * The kind of the own library on the page.
     *
     * @returns {?number}
     */
    get #openKind() {
        const library = document.querySelector('[data-library][data-is-owner]')

        return library ? Number(library.dataset.library.split('.')[0]) : null
    }

    /**
     * Returns the copy of the own library of a kind.
     *
     * @param {number} kind
     * @returns {OwnLibraryCopy}
     */
    copy(kind) {
        if (!this.#copies.has(kind)) {
            this.#copies.set(kind, new OwnLibraryCopy(this, kind, this.#addresses[kind]))
        }

        return this.#copies.get(kind)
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
            this.#copies.clear()
        } else if (this.#state.connect(this.account, document.documentElement.lang)) {
            this.#copies.clear()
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

        if (this.#openKind === null) {
            this.#syncInBackground()
        }
    }

    /**
     * Syncs once the page had time to load.
     */
    async #syncInBackground() {
        const isFirstLoad = !this.#isComplete

        if ((!isFirstLoad && !this.#isBehind && !await this.#hasWaiting()) || (isFirstLoad && navigator.connection?.saveData)) {
            return
        }

        this.#syncAfter(this.#backgroundDelay)
    }

    async #hasWaiting() {
        return (await this.#outbox.waiting(this.account)).length > 0
    }

    #onClick(event) {
        const form = event.target.closest?.('a, button')?.closest('form')

        if (form?.getAttribute('action')?.endsWith('/sign-out') && this.account !== '') {
            this.#outbox.clear(this.account)
        }
    }

    // MARK: - Triggers
    #onVisibilityChange() {
        if (!document.hidden && Date.now() - this.#askedAt > this.#visibleInterval) {
            this.sync()
        }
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
        return this.#kinds.every((kind) => this.#state.library(kind) !== null)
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

        if (!isUpToDate || await this.#hasWaiting()) {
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
        const outcome = await this.#outbox.send(this.account, { isForced })
        const isSettled = !await this.#hasWaiting()

        this.#present(outcome)

        if (!isSettled) {
            this.#syncAfter(Math.max(this.#backgroundDelay, this.#outbox.delay))
        }

        // Only a library that was never loaded doesn't wait for the own changes.
        if ((isSettled || !this.#isComplete) && (request !== null || outcome.hasSent || this.#isBehind)) {
            await this.#pull(isForced)
        }

        return isSettled
    }

    #present({ alerts, refusedKinds, hasRated }) {
        for (const kind of refusedKinds) {
            this.#state.expireLibrary(kind)
        }

        for (const alert of alerts) {
            window.dispatchEvent(new CustomEvent('present-alert', { detail: alert }))
        }

        if (hasRated) {
            window.dispatchEvent(new CustomEvent('present-notice', { detail: { kind: 'rated' } }))
        }
    }

    // MARK: - Pulling
    async #pull(isForced) {
        const knownVersion = this.#knownVersion
        const includesSchedules = isForced || this.#needsSchedules

        this.#askedAt = Date.now()
        this.progress.begin()

        try {
            const answer = await this.#fetchChanges(includesSchedules)
            const missing = []

            for (const [kind, changes] of Object.entries(answer.libraries)) {
                if (!await this.#takeChanges(Number(kind), changes)) {
                    missing.push({ kind: Number(kind), total: changes.total })
                }
            }

            await this.#load(missing, answer.syncedAt)

            const hasChanges = answer.stateVersion !== this.#state.version

            this.#state.finish(answer.stateVersion, includesSchedules)

            if (this.#knownVersion === knownVersion) {
                this.#knownVersion = answer.stateVersion
            }

            if (hasChanges) {
                window.dispatchEvent(new CustomEvent('kurozora:library-synced'))
            }

            window.dispatchEvent(new CustomEvent('kurozora:library-server-reached'))
        } finally {
            this.progress.end()
        }
    }

    async #fetchChanges(includesSchedules) {
        const openKind = this.#openKind
        const parameters = new URLSearchParams({
            account: this.account,
            version: this.#state.version,
            schedules: Number(includesSchedules),
        })

        for (const kind of this.#kinds) {
            const library = this.#state.library(kind)
            const isMissing = library === null || (kind === openKind && !(await this.#currentCopy(kind)).isLoaded)

            if (!isMissing) {
                parameters.set(`since[${kind}]`, library.since)
            }
        }

        const response = await fetch(`${this.#address}?${parameters}`, { headers: { Accept: 'application/json' } })

        if (!response.ok) {
            throw new Error(`Loading the changes failed: ${response.status}`)
        }

        return response.json()
    }

    /**
     * Takes over what changed in a library and returns whether it matches the server.
     *
     * @param {number} kind
     * @param {Object} changes
     * @returns {Promise<boolean>}
     */
    async #takeChanges(kind, { total, parts, syncedAt, images, titles, removed }) {
        if (titles === undefined) {
            return false
        }

        const hasChanges = (titles.slug?.length ?? 0) + removed.length > 0

        if (!hasChanges && this.#state.library(kind).count === total) {
            this.#state.saveLibrary(kind, { since: syncedAt })
            return true
        }

        const copy = await this.#currentCopy(kind)
        const changed = new Set()

        if (!copy.isLoaded || parts > 1) {
            return false
        }

        copy.merge(titles, changed)
        removed.forEach((slug) => changed.add(slug))
        copy.remove(removed)
        copy.finish({ syncedAt, images })

        const isMatching = copy.total === total || await this.#hasWaiting()

        await this.applyWaiting(copy)

        if (isMatching) {
            await this.#save(copy, total)
            this.#announce(kind, changed)
        }

        return isMatching
    }

    /**
     * Loads libraries from the start with the open one first.
     *
     * @param {Object[]} libraries
     * @param {number} syncedAt
     */
    async #load(libraries, syncedAt) {
        const openKind = this.#openKind
        const expectedCount = libraries.reduce((sum, { total }) => sum + total, 0)
        let appliedCount = 0

        if (expectedCount > 0) {
            this.progress.update(appliedCount, expectedCount)
        }

        libraries.sort((first, second) => Number(second.kind === openKind) - Number(first.kind === openKind))

        for (const { kind, total } of libraries) {
            const copy = await this.#currentCopy(kind)
            let changed = new Set()

            if (total > 0) {
                changed = await copy.load((count) => {
                    appliedCount += count
                    this.progress.update(appliedCount, expectedCount)
                })
            } else {
                copy.replace({}, changed)
                copy.finish({ syncedAt, images: copy.images }, true)
            }

            const count = copy.total

            await this.applyWaiting(copy)
            await this.#save(copy, count, Date.now())
            this.#announce(kind, changed)
        }
    }

    /**
     * Returns the copy of a kind as another page may have saved it.
     *
     * @param {number} kind
     * @returns {Promise<OwnLibraryCopy>}
     */
    async #currentCopy(kind) {
        const copy = this.copy(kind)

        if (!copy.isLoaded || copy.revision !== this.savedRevision(kind)) {
            await copy.restore(true)
        }

        return copy
    }

    /**
     * Returns the number of the saved copy of a kind.
     *
     * @param {number} kind
     * @returns {number}
     */
    savedRevision(kind) {
        return this.#state.revision(kind)
    }

    async #save(copy, count, loadedAt = null) {
        const revision = this.#state.revision(copy.kind) + 1

        await copy.save()
        copy.revision = revision
        this.#state.saveLibrary(copy.kind, {
            revision,
            count,
            since: copy.syncedAt,
            ...(loadedAt === null ? {} : { loadedAt }),
        })
    }

    #announce(kind, changed, operation = null) {
        window.dispatchEvent(new CustomEvent('kurozora:library-changed', { detail: { kind, changed, operation } }))
    }

    // MARK: - Pages
    /**
     * Takes over what another page of the browser synced.
     *
     * @param {StorageEvent} event
     */
    async #onStorage({ key }) {
        if (key !== LibrarySyncState.storageKey || this.account === '') {
            return
        }

        for (const copy of this.#copies.values()) {
            if (copy.isLoaded && copy.revision < this.savedRevision(copy.kind)) {
                this.#announce(copy.kind, await copy.restore(true))
            }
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

        this.#take(operation)
        this.#channel.postMessage(operation)

        try {
            await this.#outbox.add(this.account, operation)
        } catch (error) {
            console.error('Saving a library change failed:', error)
            this.#state.expireLibrary(kind)
        }

        this.#sendLater()

        if (!navigator.onLine) {
            await this.#lock(() => this.#keepChanges(kind))
        }

        await this.sync()
    }

    /**
     * Saves a library with the changes that wait to be sent.
     *
     * @param {number} kind
     */
    async #keepChanges(kind) {
        const copy = await this.#currentCopy(kind)

        if (copy.isLoaded) {
            await this.#save(copy, this.#state.library(kind)?.count ?? copy.total)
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

    #take(operation) {
        const copy = this.#copies.get(operation.kind)

        if (copy?.isLoaded) {
            this.#apply(copy, operation)
        }

        this.#announce(operation.kind, new Set(operation.slugs), operation)
    }

    /**
     * Applies the changes that wait to be sent to a copy.
     *
     * @param {OwnLibraryCopy} copy
     */
    async applyWaiting(copy) {
        const operations = copy.isLoaded ? await this.#outbox.waiting(this.account) : []

        for (const { slug, ...operation } of operations.filter(({ kind }) => kind === copy.kind)) {
            this.#apply(copy, { ...operation, slugs: [slug] })
        }
    }

    #apply(copy, { change, slugs, value, time }) {
        const { status, removal, favorite, reminder, hidden, rating } = LibraryOutbox.changes
        const fields = { [status]: 'status', [favorite]: 'favorite', [reminder]: 'reminder', [hidden]: 'hidden', [rating]: 'rating' }

        if (change === removal) {
            copy.remove(slugs)
        } else {
            copy.update(slugs, { [fields[change]]: Number(value), updated: time })
        }
    }
}
