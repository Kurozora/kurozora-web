// local-library.js

export default class LocalLibrary {
    #databaseName = 'library'
    #storeName = 'libraryData'
    #kinds = ['Anime', 'Manga', 'Game', 'LiveAction', null, 'Novel']

    /**
     * The kind that shares its titles' addresses with each kind.
     *
     * @type {Object<number, number>}
     */
    #relatedKinds = { 1: 5, 5: 1 }

    /**
     * The saved titles by their identifier.
     *
     * @type {Map<string, Object>}
     */
    #entries = new Map()

    /**
     * The last read or write of the database.
     *
     * @type {Promise<void>}
     */
    #pending

    constructor() {
        this.#pending = this.#open()

        document.addEventListener('livewire:navigated', () => this.reload())
        document.addEventListener('visibilitychange', () => {
            if (!document.hidden) {
                this.reload()
            }
        })
    }

    // MARK: - Reading
    /**
     * Returns the library status of a title.
     */
    status(kind, slug) {
        const entry = this.#entries.get(this.#identifier(kind, slug))
            ?? this.#entries.get(this.#identifier(this.#relatedKinds[kind], slug))

        return entry ? Number(entry.libraryCategory) : null
    }

    /**
     * Returns the slugs of the titles with a kind and status, or of both related kinds without a status.
     */
    async slugs(kind, status = null) {
        await this.reload()

        const kinds = status === null ? [kind, this.#relatedKinds[kind]] : [kind]

        return [...this.#entries.values()]
            .filter((entry) => kinds.includes(this.#kinds.indexOf(entry.libraryKind)))
            .filter((entry) => status === null || Number(entry.libraryCategory) === status)
            .map((entry) => entry.slug)
    }

    /**
     * Returns the status and the added date of the titles of a kind by slug.
     */
    async titles(kind) {
        await this.#pending

        return new Map([...this.#entries.values()]
            .filter((entry) => this.#kinds.indexOf(entry.libraryKind) === kind)
            .map((entry) => [entry.slug, { status: Number(entry.libraryCategory), added: entry.creationDate }]))
    }

    /**
     * Returns the number of titles by kind and status.
     */
    counts() {
        const counts = Object.fromEntries(this.#kinds.map((name, kind) => [kind, 0]))

        for (const { libraryKind, libraryCategory } of this.#entries.values()) {
            const kind = this.#kinds.indexOf(libraryKind)
            const statusKey = `${kind}.${libraryCategory}`

            counts[kind] += 1
            counts[statusKey] = (counts[statusKey] ?? 0) + 1
        }

        return counts
    }

    /**
     * Opens a random title with a kind and status.
     */
    async openRandom(kind, status, url) {
        const slugs = await this.slugs(kind, status)

        if (slugs.length > 0) {
            const slug = slugs[Math.floor(Math.random() * slugs.length)]

            window.Livewire.navigate(url.replace('__key__', encodeURIComponent(slug)))
        }
    }

    // MARK: - Writing
    /**
     * Saves or removes the library status of a title.
     */
    save(kind, slug, status) {
        const id = this.#identifier(kind, slug)
        const relatedID = this.#identifier(this.#relatedKinds[kind], slug)
        const entry = status < 0 ? null : {
            id,
            slug,
            libraryKind: this.#kinds[kind],
            libraryCategory: String(status),
            creationDate: Math.floor(Date.now() / 1000),
        }

        if (entry) {
            this.#entries.set(id, entry)
        } else {
            this.#entries.delete(id)
        }

        const isRelatedSaved = this.#entries.delete(relatedID)

        this.#dispatchChange()
        this.#pending = this.#pending
            .then(() => this.#write(id, entry))
            .then(() => isRelatedSaved ? this.#write(relatedID, null) : null)
            .then(() => this.#load())
    }

    async #write(id, entry) {
        try {
            const store = this.#store('readwrite')

            await this.#result(entry ? store.put(entry) : store.delete(id))
        } catch (error) {
            console.error('Updating the local library failed:', error)
        }
    }

    // MARK: - Loading
    /**
     * Loads the titles from the database.
     */
    reload() {
        this.#pending = this.#pending.then(() => this.#load())

        return this.#pending
    }

    async #open() {
        try {
            const request = indexedDB.open(this.#databaseName, 1)

            request.onupgradeneeded = () => request.result.createObjectStore(this.#storeName, { keyPath: 'id' })
            window.libraryDB = await this.#result(request)
        } catch (error) {
            console.error('Opening the local library failed:', error)
            return
        }

        window.dispatchEvent(new Event('librarydbloaded'))
        await this.#load()
    }

    async #load() {
        if (!window.libraryDB) {
            return
        }

        try {
            const entries = await this.#result(this.#store('readonly').getAll())

            this.#entries = new Map(entries.map((entry) => [entry.id, entry]))
            this.#dispatchChange()
        } catch (error) {
            console.error('Reading the local library failed:', error)
        }
    }

    #store(mode) {
        return window.libraryDB.transaction([this.#storeName], mode).objectStore(this.#storeName)
    }

    #result(request) {
        return new Promise((resolve, reject) => {
            request.onsuccess = () => resolve(request.result)
            request.onerror = () => reject(request.error)
        })
    }

    #identifier(kind, slug) {
        return `${this.#kinds[kind]},${slug}`
    }

    #dispatchChange() {
        window.dispatchEvent(new CustomEvent('local-library-changed'))
    }
}
