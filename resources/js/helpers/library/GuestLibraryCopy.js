import LibraryCopy from './LibraryCopy'

export default class GuestLibraryCopy extends LibraryCopy {
    #kind
    #partSize = 2000

    /**
     * The saved slugs the server has no title for.
     *
     * @type {Set}
     */
    #unknown = new Set()

    /**
     * The last comparison with the titles the browser keeps.
     *
     * @type {Promise}
     */
    #pending = Promise.resolve()

    /**
     * Returns what the server knows about titles.
     *
     * @type {Function}
     */
    fetchTitles = null

    constructor(kind) {
        super(null, kind)
        this.#kind = Number(kind)
    }

    /**
     * Takes over the titles the browser keeps and returns the slugs of the changed ones.
     *
     * @param {boolean} isForced
     * @returns {Promise<Set>}
     */
    refresh(isForced = false) {
        this.#pending = this.#pending.catch(() => null).then(() => this.restore()).then(() => this.#reconcile(isForced))

        return this.#pending
    }

    async #reconcile(isForced) {
        const entries = await window.localLibrary.titles(this.#kind)
        const isStale = isForced || this.isExpired
        const canLoad = navigator.onLine || !this.isLoaded
        const missing = [...entries.keys()].filter((slug) => canLoad && (isStale || !this.has(slug)) && !this.#unknown.has(slug))
        const changed = new Set()

        await this.#load(missing, entries, isStale, changed)
        this.remove(this.slugs.filter((slug) => !entries.has(slug)))

        for (const slug of this.slugs) {
            const { status, added } = entries.get(slug)

            if (this.value(slug, 'status') !== status || this.value(slug, 'added') !== added) {
                this.update([slug], { status, added, updated: added })
            }
        }

        await this.save()

        return changed
    }

    async #load(slugs, entries, isStale, changed) {
        const starts = Array.from({ length: Math.ceil(slugs.length / this.#partSize) }, (_, index) => index * this.#partSize)
        const answers = await Promise.all(starts.map((start) => this.fetchTitles(slugs.slice(start, start + this.#partSize))))

        for (const { titles } of answers) {
            const known = titles.slug ?? []

            this.merge({
                ...titles,
                status: known.map((slug) => entries.get(slug)?.status ?? null),
                added: known.map((slug) => entries.get(slug)?.added ?? null),
                updated: known.map((slug) => entries.get(slug)?.added ?? null),
            }, changed)
        }

        for (const slug of slugs.filter((slug) => !this.has(slug))) {
            this.#unknown.add(slug)
        }

        if (answers.length > 0) {
            this.finish(answers.at(-1), isStale)
        } else if (!this.isLoaded) {
            this.merge({}, changed)
        }
    }
}
