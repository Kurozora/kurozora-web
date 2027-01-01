import LibraryCopy from './LibraryCopy'

export default class OwnLibraryCopy extends LibraryCopy {
    #sync
    #copies

    /**
     * The number of the saved copy this one was read from.
     *
     * @type {number}
     */
    revision = 0

    constructor(sync, copies, kind, address) {
        super(address, String(kind))
        this.#sync = sync
        this.#copies = copies
        this.kind = kind
    }

    /**
     * Reads the saved copy together with the changes that wait to be sent.
     *
     * @param {boolean} isForced
     * @returns {Promise<Set>}
     */
    async restore(isForced = false) {
        if (this.isLoaded && !isForced) {
            return new Set()
        }

        this.revision = this.#copies.savedRevision(this.kind)

        const changed = await super.restore(isForced)

        await this.#copies.applyWaiting(this)

        return changed
    }

    /**
     * Syncs the library, whose changes arrive as an event.
     *
     * @returns {Promise<null>}
     */
    async refresh() {
        const syncing = this.#sync.refresh(this.kind)

        if (!this.isLoaded) {
            await syncing
        }

        return null
    }
}
