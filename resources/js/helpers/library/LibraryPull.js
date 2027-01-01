export default class LibraryPull {
    #address = '/me/library/sync'
    #copies
    #state
    #progress

    constructor(copies, state, progress) {
        this.#copies = copies
        this.#state = state
        this.#progress = progress
    }

    /**
     * Takes over the changes of the server and returns the version it is at.
     *
     * @param {boolean} includesSchedules
     * @returns {Promise<number>}
     */
    async run(includesSchedules) {
        const answer = await this.#fetchChanges(includesSchedules)
        const missing = []

        for (const [kind, changes] of Object.entries(answer.libraries)) {
            if (!await this.#takeChanges(Number(kind), changes)) {
                missing.push({ kind: Number(kind), total: changes.total })
            }
        }

        await this.#load(missing, answer.syncedAt)

        return answer.stateVersion
    }

    async #fetchChanges(includesSchedules) {
        const { account, kinds, openKind } = this.#copies
        const parameters = new URLSearchParams({
            account,
            version: this.#state.version,
            schedules: Number(includesSchedules),
        })

        for (const kind of kinds) {
            const library = this.#state.library(kind)
            const isMissing = library === null || (kind === openKind && !(await this.#copies.current(kind)).isLoaded)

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

        const copy = await this.#copies.current(kind)
        const changed = new Set()

        if (!copy.isLoaded || parts > 1) {
            return false
        }

        copy.merge(titles, changed)
        removed.forEach((slug) => changed.add(slug))
        copy.remove(removed)
        copy.finish({ syncedAt, images })

        const isMatching = copy.total === total || await this.#copies.hasWaiting()

        await this.#copies.applyWaiting(copy)

        if (isMatching) {
            await this.#copies.save(copy, total)
            this.#copies.announce(kind, changed)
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
        const { openKind } = this.#copies
        const expectedCount = libraries.reduce((sum, { total }) => sum + total, 0)
        let appliedCount = 0

        if (expectedCount > 0) {
            this.#progress.update(appliedCount, expectedCount)
        }

        libraries.sort((first, second) => Number(second.kind === openKind) - Number(first.kind === openKind))

        for (const { kind, total } of libraries) {
            const copy = await this.#copies.current(kind)
            let changed = new Set()

            if (total > 0) {
                changed = await copy.load((count) => {
                    appliedCount += count
                    this.#progress.update(appliedCount, expectedCount)
                })
            } else {
                copy.replace({}, changed)
                copy.finish({ syncedAt, images: copy.images }, true)
            }

            const count = copy.total

            await this.#copies.applyWaiting(copy)
            await this.#copies.save(copy, count, Date.now())
            this.#copies.announce(kind, changed)
        }
    }
}
