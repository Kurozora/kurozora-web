export default class LibraryPositions {
    #library
    #headerName = 'X-Library-Pages'
    #pageSize = 25
    #itemSelector = '[data-library-item]'

    /**
     * Where the lists of each library were left by address.
     *
     * @type {Map}
     */
    #libraries = new Map()

    /**
     * The page whose list is open.
     *
     * @type {?HTMLElement}
     */
    #root = null

    /**
     * The address of the open list.
     *
     * @type {string}
     */
    #url = ''

    /**
     * How far the page was scrolled when the list opened.
     *
     * @type {number}
     */
    #openedOffset = 0

    /**
     * Whether the page being opened comes from the browser's history.
     *
     * @type {boolean}
     */
    #isFromHistory = false

    constructor(library) {
        this.#library = library

        window.Livewire.hook('navigate.request', ({ uri, options }) => this.#prepare(uri, options.headers))
        document.addEventListener('livewire:navigate', ({ detail }) => {
            this.#isFromHistory = detail.history && detail.cached
        })
        document.addEventListener('livewire:navigating', () => this.#record())
        document.addEventListener('livewire:navigated', () => this.#onNavigated())
        window.addEventListener('kurozora:page-loading', ({ detail }) => this.#prepare(detail.url, detail.headers))
        window.addEventListener('kurozora:page-changing', () => this.#record())
        window.addEventListener('kurozora:page-changed', () => this.#open(false))
        window.addEventListener('kurozora:library-loaded', () => this.#onTitlesLoaded())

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
        const parameters = [...searchParams].filter(([name, value]) => name !== 'status' && value !== '')

        if (parameters.some(([name]) => name !== 'perPage' && !name.startsWith('order['))) {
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

    get #list() {
        return this.#root.dataset.library.split('.')[1]
    }

    /**
     * Asks the server for every page up to where the lists at an address were left.
     *
     * @param {string|URL} url
     * @param {Object} headers
     */
    #prepare(url, headers) {
        this.#record()
        this.#forgetVisit(url)

        const lists = this.#libraries.get(this.#address(url))?.lists ?? new Map()
        const pages = [...lists].filter(([, { page }]) => page > 1).map(([list, { page }]) => `${list}:${page}`)

        if (pages.length > 0) {
            headers[this.#headerName] = pages.join(',')
        }
    }

    // MARK: - Recording
    #record() {
        const { root } = this.#library

        if (!root || root !== this.#root) {
            return
        }

        const address = this.#address(this.#url)
        const position = this.#position

        if (address === null || position === null) {
            return
        }

        if (!this.#libraries.has(address)) {
            this.#libraries.set(address, { isOwn: root.hasAttribute('data-library-keeps-place'), lists: new Map() })
        }

        this.#libraries.get(address).lists.set(this.#list, { offset: window.scrollY, ...position })
    }

    /**
     * The titles on screen and the page of the last one, or null when no list is drawn.
     *
     * @returns {?Object}
     */
    get #position() {
        const { singleList } = this.#library
        const items = this.#items

        if (singleList) {
            return { titles: singleList.position, page: 1 }
        }

        if (!items) {
            return null
        }

        if (!this.#isScrolledPastTop) {
            return { titles: [], page: 1 }
        }

        const top = this.#headerBottom
        const rows = [...items.querySelectorAll(this.#itemSelector)]
            .map((item, index) => ({ slug: item.dataset.libraryItem, index, rect: item.getBoundingClientRect() }))
        const visible = rows.filter(({ rect }) => rect.bottom > top && rect.top < window.innerHeight)
        const kept = visible.length > 0 ? visible : rows.slice(-1)
        const pageSize = Number(new URL(this.#url, window.location.href).searchParams.get('perPage')) || this.#pageSize

        return {
            titles: kept.map(({ slug, rect }) => ({ slug, top: rect.top })),
            page: (this.#library.component?.firstPage ?? 1) + Math.floor((kept.at(-1)?.index ?? 0) / pageSize),
        }
    }

    get #items() {
        return this.#root.querySelector('[data-library-items]')
    }

    get #headerBottom() {
        return this.#root.querySelector('[data-page-header]').getBoundingClientRect().bottom
    }

    /**
     * Whether the start of the open list is behind the page header or gone.
     *
     * @returns {boolean}
     */
    get #isScrolledPastTop() {
        const { singleList } = this.#library

        if (singleList) {
            return singleList.position.length > 0
        }

        return !this.#items || this.#items.getBoundingClientRect().top < this.#headerBottom
    }

    // MARK: - Restoring
    #onNavigated() {
        const isFromHistory = this.#isFromHistory

        this.#isFromHistory = false

        // Livewire scrolls new pages to the top after this event.
        requestAnimationFrame(() => this.#open(true, isFromHistory))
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

    #open(isNavigation, isRestored = false) {
        const { root } = this.#library

        this.#root = root

        if (!root) {
            return
        }

        this.#url = root.dataset.paginatedUrl ?? window.location.href

        if (!isRestored) {
            this.#restore(isNavigation)
        }

        this.#openedOffset = window.scrollY
    }

    #onTitlesLoaded() {
        if (this.#root && window.scrollY === this.#openedOffset) {
            this.#restore(false)
        }
    }

    /**
     * Scrolls the open list back to where it was left.
     *
     * @param {boolean} isNavigation
     */
    #restore(isNavigation) {
        const { singleList } = this.#library
        const address = this.#address(this.#url)
        const { titles, offset } = this.#libraries.get(address)?.lists.get(this.#list) ?? { titles: [], offset: 0 }

        if (address === null || (singleList && new URL(this.#url, window.location.href).searchParams.has('status'))) {
            return
        }

        if (titles.length === 0) {
            if (isNavigation || this.#isScrolledPastTop) {
                window.scrollTo({ top: offset, behavior: 'instant' })
            }
        } else if (singleList) {
            singleList.settle(titles)
        } else {
            this.#restoreTitle(titles)
        }
    }

    #restoreTitle(titles) {
        for (const { slug, top } of titles) {
            const item = this.#root.querySelector(`[data-library-item="${CSS.escape(slug)}"]`)

            if (item) {
                window.scrollBy({ top: item.getBoundingClientRect().top - top, behavior: 'instant' })
                return
            }
        }
    }
}
