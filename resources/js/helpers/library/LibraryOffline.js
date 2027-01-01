import LibraryCopyStorage from './LibraryCopyStorage'
import LibraryOfflineStore from './LibraryOfflineStore'
import LibraryRow from './LibraryRow'

export default class LibraryOffline {
    #sync
    #storageKey = 'libraryOffline'
    #placeKey = 'libraryPlace'
    #displaysKey = 'libraryDisplays'
    #lockName = 'library-offline'
    #viewModes = ['0', '1']
    #installedModes = ['standalone', 'window-controls-overlay']
    #delay = 3000
    #lifetime = 604800000
    #timer = null

    /**
     * The place the store was last told about.
     *
     * @type {string}
     */
    #storedPlace = ''

    constructor(sync) {
        this.#sync = sync

        document.addEventListener('livewire:navigated', () => this.#connect())

        for (const name of ['kurozora:library-server-reached', 'local-library-changed', 'online']) {
            window.addEventListener(name, () => this.#storeLater())
        }

        for (const name of ['kurozora:page-changed', 'kurozora:library-opened']) {
            window.addEventListener(name, () => this.#storePlace())
        }

        navigator.serviceWorker?.addEventListener('controllerchange', () => this.#storeLater())
    }

    // MARK: - Page
    get #pages() {
        const { libraryOfflinePages } = document.querySelector('[data-library-offline-pages]')?.dataset ?? {}

        return libraryOfflinePages ? JSON.parse(libraryOfflinePages) : null
    }

    /**
     * What the browser stored for whom.
     *
     * @returns {Object}
     */
    get #state() {
        return JSON.parse(localStorage.getItem(this.#storageKey) ?? '{}')
    }

    #saveState(values) {
        localStorage.setItem(this.#storageKey, JSON.stringify({ ...this.#state, ...values }))
    }

    get #isAvailable() {
        return 'caches' in window && 'locks' in navigator && Boolean(navigator.serviceWorker?.controller)
    }

    async #connect() {
        if (!navigator.onLine || this.#pages === null) {
            return
        }

        await this.#openAccount()
        this.#saveState({ language: document.documentElement.lang })
        this.#storePlace()
        this.#storeLater()
    }

    /**
     * Drops what the browser stored for another account.
     */
    async #openAccount() {
        const { account } = this.#sync

        if (this.#state.account === account) {
            return
        }

        localStorage.setItem(this.#storageKey, JSON.stringify({ account }))
        this.#storedPlace = ''

        if ('caches' in window) {
            await LibraryOfflineStore.clear()
        }
    }

    // MARK: - Storing
    #storeLater() {
        clearTimeout(this.#timer)
        this.#timer = setTimeout(() => this.#store(), this.#delay)
    }

    async #store() {
        const { saveData = false } = navigator.connection ?? {}
        const canStore = this.#isAvailable && navigator.onLine && !saveData && !this.#sync.progress.isSyncing

        if (!canStore || this.#pages === null || !this.#hasTitles) {
            return
        }

        try {
            await navigator.locks.request(this.#lockName, { ifAvailable: true }, async (lock) => {
                if (lock) {
                    await this.#storePages()
                    await this.#storeArtwork()
                }
            })
        } catch (error) {
            console.error('Storing the library for offline use failed:', error)
        }
    }

    /**
     * Whether a library has titles.
     *
     * @returns {boolean}
     */
    get #hasTitles() {
        const { account, counts } = this.#sync
        const guestCounts = window.localLibrary?.counts() ?? {}

        return Object.values(account === '' ? guestCounts : counts).some((count) => count > 0)
    }

    async #storePages() {
        const { account } = this.#sync
        const { version, libraries, settings } = this.#pages
        const kinds = await this.#storableKinds()
        const pages = kinds.flatMap((kind) => this.#storableViewModes(kind).map((viewMode) => ({ address: libraries[kind], viewMode })))
        const names = pages.map(({ address, viewMode }) => `${address}:${viewMode}`)
        const signature = [account, document.documentElement.lang, version, ...names].join('|')
        const { signature: storedSignature, storedAt = 0 } = this.#state

        if (signature === storedSignature && Date.now() - storedAt < this.#lifetime) {
            return
        }

        await LibraryOfflineStore.storePages([...pages, ...settings.map((address) => ({ address }))], account)
        this.#saveState({ signature, storedAt: Date.now() })
        await this.#storePlace()
    }

    /**
     * Returns the kinds whose titles the browser knows.
     *
     * @returns {Promise<string[]>}
     */
    async #storableKinds() {
        const kinds = Object.keys(this.#pages.libraries)

        if (this.#sync.account !== '') {
            return kinds
        }

        const counts = window.localLibrary.counts()
        const copies = await Promise.all(kinds.map((kind) => LibraryCopyStorage.read(kind)))

        return kinds.filter((kind, index) => counts[kind] === 0 || copies[index] !== null)
    }

    /**
     * Returns the view modes to store a library in.
     *
     * @param {string} kind
     * @returns {Array}
     */
    #storableViewModes(kind) {
        const { account, counts } = this.#sync

        if (account === '') {
            return [null]
        }

        return counts[kind] > 0 ? this.#viewModes : this.#viewModes.slice(0, 1)
    }

    /**
     * Keeps which library opens first and the view mode of each library.
     */
    async #storePlace() {
        const pages = this.#pages

        if (!this.#isAvailable || pages === null || this.#state.signature === undefined) {
            return
        }

        const displays = window.settings?.value(this.#displaysKey) ?? {}
        const [lastKind] = localStorage.getItem(this.#placeKey)?.split('.') ?? []
        const libraries = Object.entries(pages.libraries)
        const place = {
            address: pages.libraries[lastKind] ?? libraries[0][1],
            viewModes: Object.fromEntries(libraries.map(([kind, address]) => [address, displays[`${kind}.view`] || this.#viewModes[0]])),
        }

        if (JSON.stringify(place) !== this.#storedPlace) {
            this.#storedPlace = JSON.stringify(place)
            await LibraryOfflineStore.storePlace(place)
        }
    }

    // MARK: - Artwork
    get #isInstalled() {
        return navigator.standalone === true || this.#installedModes.some((mode) => window.matchMedia(`(display-mode: ${mode})`).matches)
    }

    async #storeArtwork() {
        const { account, counts, revisions } = this.#sync
        const artwork = JSON.stringify(account === '' ? window.localLibrary.counts() : [counts, revisions])

        if (!this.#isInstalled || navigator.connection?.type === 'cellular' || this.#state.artwork === artwork) {
            return
        }

        if (this.#state.artwork === undefined) {
            navigator.storage?.persist?.().catch((error) => console.error('Asking for permanent storage failed:', error))
        }

        const addresses = []

        for (const kind of Object.keys(this.#pages.libraries)) {
            const { images, columns } = await LibraryCopyStorage.read(kind) ?? {}

            if (columns) {
                addresses.push(...this.#artwork(columns.poster, images.poster, 1), ...this.#artwork(columns.banner, images.banner, 0))
            }
        }

        await LibraryOfflineStore.storeArtwork(addresses)
        this.#saveState({ artwork })
    }

    /**
     * Returns the addresses of images in the size that is stored.
     *
     * @param {Array} [images]
     * @param {Object} [patterns]
     * @param {number} size
     * @returns {string[]}
     */
    #artwork(images = [], patterns, size) {
        return images.filter((image) => image)
            .map((image) => LibraryRow.imageAddress(image, image[5][size] > 0 ? patterns.copies[size] : patterns.full))
    }
}
