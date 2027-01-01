import LibraryCopyStorage from './LibraryCopyStorage'
import LibraryOutbox from './LibraryOutbox'
import OwnLibraryCopy from './OwnLibraryCopy'

export default class OwnLibraryCopies {
    #sync
    #state
    #outbox
    #copies = new Map()

    constructor(sync, state, outbox) {
        this.#sync = sync
        this.#state = state
        this.#outbox = outbox
    }

    /**
     * The identifier of the signed-in account.
     *
     * @returns {string}
     */
    get account() {
        return LibraryCopyStorage.account
    }

    /**
     * The addresses of the libraries by kind.
     *
     * @returns {Object}
     */
    get #addresses() {
        return JSON.parse(document.querySelector('[data-library-sync]')?.dataset.librarySyncAddresses ?? '{}')
    }

    get kinds() {
        return Object.keys(this.#addresses).map(Number)
    }

    /**
     * The kind of the own library on the page.
     *
     * @returns {?number}
     */
    get openKind() {
        const library = document.querySelector('[data-library][data-is-owner]')

        return library ? Number(library.dataset.library.split('.')[0]) : null
    }

    // MARK: - Copies
    /**
     * Returns the copy of the own library of a kind.
     *
     * @param {number} kind
     * @returns {OwnLibraryCopy}
     */
    copy(kind) {
        if (!this.#copies.has(kind)) {
            this.#copies.set(kind, new OwnLibraryCopy(this.#sync, this, kind, this.#addresses[kind]))
        }

        return this.#copies.get(kind)
    }

    /**
     * Returns the copy of a kind as another page may have saved it.
     *
     * @param {number} kind
     * @returns {Promise<OwnLibraryCopy>}
     */
    async current(kind) {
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

    /**
     * Saves a copy and what is known about it.
     *
     * @param {OwnLibraryCopy} copy
     * @param {number} count
     * @param {?number} loadedAt
     */
    async save(copy, count, loadedAt = null) {
        const revision = this.savedRevision(copy.kind) + 1

        await copy.save()
        copy.revision = revision
        this.#state.saveLibrary(copy.kind, {
            revision,
            count,
            since: copy.syncedAt,
            ...(loadedAt === null ? {} : { loadedAt }),
        })
    }

    /**
     * Takes over what another page of the browser saved.
     */
    async restoreOutdated() {
        for (const copy of this.#copies.values()) {
            if (copy.isLoaded && copy.revision < this.savedRevision(copy.kind)) {
                this.announce(copy.kind, await copy.restore(true))
            }
        }
    }

    forget() {
        this.#copies.clear()
    }

    /**
     * Tells the page which titles of a library changed.
     *
     * @param {number} kind
     * @param {Set<string>} changed
     * @param {?Object} operation
     */
    announce(kind, changed, operation = null) {
        window.dispatchEvent(new CustomEvent('kurozora:library-changed', { detail: { kind, changed, operation } }))
    }

    // MARK: - Own changes
    /**
     * Shows a change to titles.
     *
     * @param {Object} operation
     */
    take(operation) {
        const copy = this.#copies.get(operation.kind)

        if (copy?.isLoaded) {
            this.#apply(copy, operation)
        }

        this.announce(operation.kind, new Set(operation.slugs), operation)
    }

    /**
     * Whether changes wait to be sent.
     *
     * @returns {Promise<boolean>}
     */
    async hasWaiting() {
        return (await this.#outbox.waiting(this.account)).length > 0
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
