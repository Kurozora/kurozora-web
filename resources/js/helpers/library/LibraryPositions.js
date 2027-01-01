export default class LibraryPositions {
    #library

    /**
     * Where the lists of each library were left by address.
     *
     * @type {Map}
     */
    #libraries = new Map()

    /**
     * The page whose lists are open.
     *
     * @type {?HTMLElement}
     */
    #root = null

    /**
     * The address of the open page.
     *
     * @type {string}
     */
    #url = ''

    /**
     * Whether the page being opened comes from the browser's history.
     *
     * @type {boolean}
     */
    #isFromHistory = false

    constructor(library) {
        this.#library = library

        document.addEventListener('livewire:navigate', ({ detail }) => this.#onNavigate(detail))
        document.addEventListener('livewire:navigating', () => this.#record())
        document.addEventListener('livewire:navigated', () => this.#onNavigated())
        window.addEventListener('kurozora:page-changing', () => this.#record())
        window.addEventListener('kurozora:page-changed', () => this.#open(false))

        this.#onNavigated()
    }

    // MARK: - Addresses
    /**
     * Returns the address that the lists of a library share, or null when a search or filter narrows it.
     *
     * @param {string|URL} url
     * @returns {?string}
     */
    #address(url) {
        const { pathname, searchParams } = new URL(url, window.location.href)
        const parameters = [...searchParams].filter(([name, value]) => !['status', 'page', 'perPage'].includes(name) && value !== '')

        if (parameters.some(([name]) => !name.startsWith('order['))) {
            return null
        }

        return [pathname, ...parameters.map((parameter) => parameter.join('=')).sort()].join('|')
    }

    /**
     * Returns the address of the profile that a library belongs to.
     *
     * @param {string|URL} url
     * @returns {string}
     */
    #profile(url) {
        const { pathname } = new URL(url, window.location.href)

        return pathname.slice(0, pathname.lastIndexOf('/') + 1)
    }

    // MARK: - Recording
    #record() {
        const { root, pages } = this.#library
        const address = this.#address(this.#url)

        if (!pages || root !== this.#root || address === null) {
            return
        }

        if (!this.#libraries.has(address)) {
            this.#libraries.set(address, { isOwn: root.hasAttribute('data-library-keeps-place'), places: new Map() })
        }

        const { places } = this.#libraries.get(address)

        for (const list of pages.lists) {
            places.set(list.status, list.isOpen ? { titles: list.position, offset: window.scrollY } : list.place)
        }
    }

    /**
     * Forgets another person's library when it's about to open from a page outside of it.
     *
     * @param {string|URL} url
     */
    #forgetVisit(url) {
        const profile = this.#profile(url)

        if (this.#root && this.#profile(this.#url) === profile) {
            return
        }

        for (const [address, { isOwn }] of this.#libraries) {
            if (!isOwn && address.startsWith(profile)) {
                this.#libraries.delete(address)
            }
        }
    }

    // MARK: - Restoring
    #onNavigate({ url, history, cached }) {
        this.#isFromHistory = history && cached

        if (!cached) {
            this.#forgetVisit(url)
        }
    }

    #onNavigated() {
        const isFromHistory = this.#isFromHistory

        this.#isFromHistory = false

        // Livewire scrolls new pages to the top after this event.
        requestAnimationFrame(() => this.#open(true, isFromHistory))
    }

    #open(isNavigation, isRestored = false) {
        const { root, pages } = this.#library

        this.#root = root

        if (!pages) {
            return
        }

        this.#url = root.dataset.paginatedUrl ?? window.location.href

        const places = this.#libraries.get(this.#address(this.#url))?.places

        for (const list of pages.lists) {
            list.place = places?.get(list.status) ?? null
        }

        if (!isRestored) {
            this.#restore(isNavigation)
        }
    }

    /**
     * Scrolls the open list back to where it was left.
     *
     * @param {boolean} isNavigation
     */
    #restore(isNavigation) {
        const { open } = this.#library.pages
        const { searchParams } = new URL(this.#url, window.location.href)
        const { titles, offset } = open.place ?? { titles: [], offset: 0 }

        if (searchParams.has(open.status === null ? 'status' : 'page')) {
            return
        }

        if (titles.length > 0) {
            open.settle(titles)
        } else if (isNavigation || open.position.length > 0) {
            window.scrollTo({ top: offset, behavior: 'instant' })
        }
    }
}
