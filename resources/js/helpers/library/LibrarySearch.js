export default class LibrarySearch {
    #library
    #settings
    #sortTypesKey = 'librarySortTypes'
    #placeKey = 'libraryPlace'
    #singleListKey = 'list'
    #fallbackOrder = 'updated_at:desc'
    #orderPrefix = 'order['
    #otherLetters = '.'
    #filledSuffix = '_fill'
    #selectedLetterClass = 'text-tint'
    #searchedFields = ['title', 'tagline', 'genres']

    constructor(library, settings) {
        this.#library = library
        this.#settings = settings
    }

    get #parameters() {
        return this.#library.url.searchParams
    }

    get #form() {
        return this.#library.root.querySelector('form[data-search-bar]')
    }

    // MARK: - Stored pages
    /**
     * Prepares a stored page for the status and order its address asks for.
     */
    prepare() {
        const { root } = this.#library
        const [kind, list] = root.dataset.library.split('.')
        const pages = [...root.querySelectorAll('[data-library-page]')]

        for (const page of pages) {
            page.dataset.libraryOrder = this.#order(page.dataset.libraryPage) ?? this.#fallbackOrder
        }

        const askedStatus = this.#askedStatus

        if (list === this.#singleListKey) {
            if (askedStatus !== undefined) {
                pages[0].dataset.libraryOpened = askedStatus
            }

            return
        }

        const status = askedStatus ?? this.#lastStatus(kind)
        const wanted = pages.find((page) => page.dataset.libraryPage === status)

        if (wanted) {
            for (const page of pages) {
                page.toggleAttribute('data-is-open', page === wanted)
            }

            root.dataset.library = `${kind}.${status}`
        }
    }

    get #askedStatus() {
        const value = this.#parameters.get('status')
        const options = [...this.#library.root.querySelectorAll('[data-library-status]')]

        return options.find((option) => option.value === value)?.dataset.libraryStatus
    }

    #lastStatus(kind) {
        const place = localStorage.getItem(this.#placeKey)?.split('.') ?? []

        return place.find((part) => part.startsWith(`${kind}:`))?.split(':')[1]
    }

    // MARK: - Orders
    /**
     * Returns the chosen order of a status.
     *
     * @param {?number|string} status
     * @returns {?string}
     */
    #order(status) {
        const { root, kind, isOwner } = this.#library
        const askedOrder = this.#askedOrder

        if (askedOrder !== null || !isOwner) {
            return askedOrder
        }

        const list = root.dataset.library.endsWith(`.${this.#singleListKey}`) ? this.#singleListKey : status

        return this.#settings.value(this.#sortTypesKey)?.[kind]?.[list] ?? null
    }

    get #askedOrder() {
        const order = [...this.#parameters].find(([name, value]) => name.startsWith(this.#orderPrefix) && value !== '')

        return order ? `${order[0].slice(this.#orderPrefix.length, -1)}:${order[1]}` : null
    }

    // MARK: - Searching
    /**
     * Lists the titles of the copy that the address of the page searches for.
     */
    apply() {
        const { pages } = this.#library

        for (const list of pages.lists) {
            list.order = this.#order(list.status) ?? this.#fallbackOrder
        }

        this.render()
        pages.search()
    }

    /**
     * Returns the titles that the search leaves.
     *
     * @param {LibraryCopy} copy
     * @returns {?Set}
     */
    matches(copy) {
        const words = this.#words(this.#parameters.get('q'))
        const letter = this.#parameters.get('letter') ?? ''

        if (words.length === 0 && letter === '') {
            return null
        }

        return new Set(copy.slugs.filter((slug) => {
            const isListed = letter === '' || this.#startsWith(copy.value(slug, 'title'), letter)

            if (!isListed || words.length === 0) {
                return isListed
            }

            const candidates = this.#searchedFields.flatMap((field) => this.#words(copy.value(slug, field)))

            return words.every((word) => candidates.some((candidate) => this.#fits(candidate, word)))
        }))
    }

    #plain(text) {
        return (text ?? '').normalize('NFKD').replace(/\p{M}/gu, '').trim().toLowerCase()
    }

    #words(text) {
        return this.#plain(text).split(/[^\p{L}\p{N}]+/u).filter(Boolean)
    }

    #startsWith(title, letter) {
        const [first = ''] = this.#plain(title)

        return letter === this.#otherLetters ? !/[a-z]/.test(first) : first === letter
    }

    /**
     * Whether a word of a title fits a word of the search.
     *
     * @param {string} candidate
     * @param {string} word
     * @returns {boolean}
     */
    #fits(candidate, word) {
        const maximumEdits = word.length >= 9 ? 2 : word.length >= 4 ? 1 : 0

        return candidate.includes(word)
            || (candidate[0] === word[0]
                && Math.abs(candidate.length - word.length) <= maximumEdits
                && this.#distance(candidate, word) <= maximumEdits)
    }

    /**
     * Returns the number of typing mistakes between two words.
     *
     * @param {string} first
     * @param {string} second
     * @returns {number}
     */
    #distance(first, second) {
        const rows = [Array.from({ length: second.length + 1 }, (_, index) => index)]

        for (let row = 1; row <= first.length; row++) {
            rows[row] = [row]

            for (let column = 1; column <= second.length; column++) {
                const cost = Number(first[row - 1] !== second[column - 1])
                const isSwapped = row > 1 && column > 1 && first[row - 1] === second[column - 2] && first[row - 2] === second[column - 1]

                rows[row][column] = Math.min(
                    rows[row - 1][column] + 1,
                    rows[row][column - 1] + 1,
                    rows[row - 1][column - 1] + cost,
                    isSwapped ? rows[row - 2][column - 2] + 1 : Infinity,
                )
            }
        }

        return rows[first.length][second.length]
    }

    // MARK: - Drawing
    /**
     * Shows the search in the search bar.
     */
    render() {
        const input = this.#form.elements.q

        if (document.activeElement !== input) {
            input.value = this.#parameters.get('q') ?? ''
        }

        this.renderOrder()
    }

    /**
     * Shows the order and letter of the open status in the menu.
     */
    renderOrder() {
        const menu = this.#library.root.querySelector('[data-search-order]')
        const order = this.#order(this.#library.list.status)
        const letter = this.#parameters.get('letter') ?? ''
        const [askedName, askedDirection] = this.#askedOrder?.split(':') ?? []

        for (const choice of menu.querySelectorAll(`[data-search-choice^="${this.#orderPrefix}"]`)) {
            const isChosen = `${choice.dataset.searchChoice.slice(this.#orderPrefix.length, -1)}:${choice.value}` === order

            choice.setAttribute('aria-checked', String(isChosen))
            choice.querySelector('[data-menu-check]').classList.toggle('invisible', !isChosen)
        }

        for (const choice of menu.querySelectorAll('[data-search-choice="letter"]')) {
            choice.setAttribute('aria-checked', String(choice.value === letter))
            choice.classList.toggle(this.#selectedLetterClass, choice.value === letter)
        }

        for (const submenu of menu.querySelectorAll('[data-submenu]')) {
            const chosen = submenu.querySelector('[data-search-choice][aria-checked="true"]')

            for (const label of submenu.querySelectorAll(':is([data-submenu-trigger], [data-submenu-header]) [data-menu-subtitle]')) {
                label.textContent = chosen?.textContent.trim() ?? ''
            }
        }

        for (const input of menu.querySelectorAll(`input[name^="${this.#orderPrefix}"]`)) {
            input.value = input.name === `${this.#orderPrefix}${askedName}]` ? askedDirection : ''
        }

        menu.querySelector('input[name="letter"]').value = letter
        menu.querySelector('[data-search-ordering]').hidden = order === null
        this.#renderOrderIcon(menu.querySelector('[data-search-order-trigger] use'), order !== null || letter !== '')
    }

    #renderOrderIcon(icon, isActive) {
        const symbol = icon.getAttribute('href').replace(new RegExp(`${this.#filledSuffix}$`), '')

        icon.setAttribute('href', isActive ? symbol + this.#filledSuffix : symbol)
    }
}
