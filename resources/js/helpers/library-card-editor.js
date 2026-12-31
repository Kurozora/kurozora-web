export default class LibraryCardEditor {
    /**
     * The most titles on a card.
     *
     * @type {number}
     */
    static #maximumTitles = 8

    /**
     * The number of titles in front in Matte and Foil.
     *
     * @type {number}
     */
    static #leadingTitles = 3

    /**
     * The distance the pointer moves before a title follows it.
     *
     * @type {number}
     */
    static #dragThreshold = 4

    /**
     * The function called with every new choice.
     *
     * @type {Function}
     */
    #onChange

    /**
     * What the user picked.
     *
     * @type {Object}
     */
    #choice = {}

    /**
     * The titles picked in the chooser.
     *
     * @type {Object[]}
     */
    #picks = []

    /**
     * The title being dragged.
     *
     * @type {Object|null}
     */
    #drag = null

    /**
     * The number of the latest request for titles.
     *
     * @type {number}
     */
    #request = 0

    /**
     * The timer of the search.
     *
     * @type {number|undefined}
     */
    #searchTimer

    /**
     * The observer of the end of the list.
     *
     * @type {IntersectionObserver|null}
     */
    #observer = null

    /**
     * Create a new instance.
     *
     * @param {Function} onChange
     */
    constructor(onChange) {
        this.#onChange = onChange

        document.addEventListener('click', (event) => this.#clicked(event))
        document.addEventListener('change', (event) => this.#changed(event))
        document.addEventListener('input', ({ target }) => {
            if (target.matches('[data-library-search]')) {
                clearTimeout(this.#searchTimer)
                this.#searchTimer = setTimeout(() => this.#search(), 300)
            }
        })
        document.addEventListener('pointerdown', (event) => this.#pressed(event))
        document.addEventListener('pointermove', (event) => this.#moved(event))
        document.addEventListener('pointerup', () => this.#dropped())
        document.addEventListener('pointercancel', () => this.#dropped())
        document.addEventListener('keydown', (event) => this.#keyPressed(event))
    }

    /**
     * The dialog on the page.
     *
     * @returns {HTMLElement}
     */
    get #dialog() {
        return document.querySelector('[data-share-dialog]')
    }

    /**
     * The controls of the card.
     *
     * @returns {HTMLElement}
     */
    get #controls() {
        return this.#dialog.querySelector('[data-share-library]')
    }

    /**
     * The places with a title.
     *
     * @returns {HTMLElement[]}
     */
    get #places() {
        return [...this.#controls.querySelectorAll('[data-library-place][data-library-pick]')]
    }

    /**
     * Whether a title is being dragged.
     *
     * @returns {boolean}
     */
    get isDragging() {
        return this.#drag?.isLifted ?? false
    }

    /**
     * What the user picked in the text of the website.
     *
     * @returns {string}
     */
    get text() {
        const { kind, status, titles, numbers } = this.#choice

        return [kind, status, titles.join('.'), numbers.join('.')].join('~')
    }

    /**
     * Shows the controls that came with a card.
     *
     * @param {HTMLTemplateElement} template
     */
    show(template) {
        const [kind, status, titles, numbers] = template.dataset.libraryControls.split('~')
        const split = (text) => text === '' ? [] : text.split('.')
        this.#choice = { kind, status, titles: split(titles), numbers: split(numbers) }

        const focusedControl = this.#controls.contains(document.activeElement) ? LibraryCardEditor.#selector(document.activeElement) : null
        this.#controls.replaceChildren(template.content.cloneNode(true))

        if (focusedControl) {
            this.#controls.querySelector(focusedControl)?.focus({ preventScroll: true })
        }
    }

    /**
     * Returns the selector that finds a control again.
     *
     * @param {HTMLElement} element
     * @returns {string|null}
     */
    static #selector({ dataset }) {
        if (dataset.libraryPick) {
            return `[data-library-pick="${CSS.escape(dataset.libraryPick)}"]`
        }

        if (dataset.libraryAction) {
            return `[data-library-action="${dataset.libraryAction}"]`
        }

        if (dataset.libraryNumber) {
            return `[data-library-number="${dataset.libraryNumber}"]`
        }

        return dataset.libraryControl ? `[data-library-control="${dataset.libraryControl}"]` : null
    }

    /**
     * Changes the choice.
     *
     * @param {Object} choice
     */
    #change(choice) {
        this.#choice = { ...this.#choice, ...choice }
        this.#onChange(this.text)
    }

    /**
     * Performs the action of a clicked control.
     *
     * @param {Event} event
     */
    #clicked({ target }) {
        const action = target.closest('[data-library-action]')
        const row = target.closest('[data-library-choice]')
        const removal = target.closest('[data-library-remove]')

        if (action?.dataset.libraryAction === 'reset') {
            this.#change({ status: '', titles: [], numbers: [] })
        } else if (row) {
            this.#toggle(row)
        } else if (removal) {
            const place = [...removal.closest('[data-library-tray]').children].indexOf(removal.parentElement)
            this.#picks.splice(place, 1)
            this.#updatePicks()
            this.#dialog.querySelectorAll('[data-library-remove]')[Math.min(place, this.#picks.length - 1)]?.focus()
        }
    }

    /**
     * Applies a picked status or number.
     *
     * @param {Event} event
     */
    #changed({ target }) {
        if (target.dataset.libraryControl === 'status') {
            this.#change({ status: target.value })
        } else if (target.dataset.libraryControl === 'number') {
            const numbers = Array.from(
                this.#controls.querySelectorAll('[data-library-control="number"]'),
                (menu) => menu.querySelector('option[selected]').value,
            )
            const place = Number(target.dataset.libraryNumber)
            const otherPlace = numbers.indexOf(target.value)

            if (otherPlace >= 0) {
                numbers[otherPlace] = numbers[place]
            }

            numbers[place] = target.value
            this.#change({ numbers })
        }
    }

    // MARK: - Order

    /**
     * Gets ready to drag a title.
     *
     * @param {PointerEvent} event
     */
    #pressed({ target, button, clientX, clientY }) {
        const place = target.closest?.('[data-library-place][data-library-pick]')

        if (!place || button !== 0) {
            return
        }

        const places = this.#places
        this.#drag = {
            place,
            index: places.indexOf(place),
            frames: places.map((element) => element.getBoundingClientRect()),
            startIndex: places.indexOf(place),
            startX: clientX,
            startY: clientY,
            isLifted: false,
        }
    }

    /**
     * Moves the dragged title with the pointer.
     *
     * @param {PointerEvent} event
     */
    #moved({ clientX, clientY }) {
        const drag = this.#drag

        if (!drag) {
            return
        }

        const distanceX = clientX - drag.startX
        const distanceY = clientY - drag.startY

        if (!drag.isLifted) {
            if (Math.hypot(distanceX, distanceY) < LibraryCardEditor.#dragThreshold) {
                return
            }

            drag.isLifted = true
            drag.place.dataset.lifted = ''
        }

        const start = drag.frames[drag.startIndex]
        const centerX = start.x + start.width / 2 + distanceX
        const centerY = start.y + start.height / 2 + distanceY
        const distances = drag.frames.map(({ x, y, width, height }) => Math.hypot(x + width / 2 - centerX, y + height / 2 - centerY))
        const index = distances.indexOf(Math.min(...distances))

        if (index !== drag.index) {
            this.#move(drag.place, index)
            drag.index = index
        }

        const frame = drag.frames[drag.index]
        drag.place.style.transform = `translate(${start.x + distanceX - frame.x}px, ${start.y + distanceY - frame.y}px) scale(1.07) rotate(-3deg)`
    }

    /**
     * Keeps the new order after a drag.
     */
    #dropped() {
        const drag = this.#drag
        this.#drag = null

        if (!drag?.isLifted) {
            return
        }

        delete drag.place.dataset.lifted
        drag.place.style.transform = ''
        this.#change({ titles: this.#order })
    }

    /**
     * Moves the focused title with the arrow keys.
     *
     * @param {KeyboardEvent} event
     */
    #keyPressed(event) {
        const step = { ArrowLeft: -1, ArrowRight: 1, ArrowUp: -4, ArrowDown: 4 }[event.key]

        if (!step || !event.target.matches('[data-library-place][data-library-pick]')) {
            return
        }

        event.preventDefault()

        const places = this.#places
        const index = places.indexOf(event.target) + step

        if (index >= 0 && index < places.length) {
            this.#move(event.target, index)
            event.target.focus({ preventScroll: true })
            this.#change({ titles: this.#order })
        }
    }

    /**
     * The titles in the order of their places.
     *
     * @returns {string[]}
     */
    get #order() {
        return this.#places.map(({ dataset }) => dataset.libraryPick)
    }

    /**
     * Moves a title to another place.
     *
     * @param {HTMLElement} place
     * @param {number} index
     */
    #move(place, index) {
        const others = this.#places.filter((element) => element !== place)
        const frames = new Map(others.map((element) => [element, element.getBoundingClientRect()]))

        // Moving the others keeps the pointer on the dragged title.
        if (index < this.#places.indexOf(place)) {
            place.after(...others.slice(index, this.#places.indexOf(place)))
        } else {
            place.before(...others.slice(this.#places.indexOf(place), index))
        }

        this.#places.forEach((element, position) => {
            const badge = element.querySelector('[data-library-badge]')
            badge.textContent = position + 1
            badge.dataset.libraryBadge = position < LibraryCardEditor.#leadingTitles ? 'leading' : ''
        })

        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            return
        }

        for (const [element, { x, y }] of frames) {
            const frame = element.getBoundingClientRect()

            if (frame.x !== x || frame.y !== y) {
                element.animate([{ transform: `translate(${x - frame.x}px, ${y - frame.y}px)` }, { transform: 'none' }], { duration: 180, easing: 'ease-out' })
            }
        }
    }

    // MARK: - Titles

    /**
     * Starts with the titles on the card.
     */
    startChoosing() {
        this.#picks = this.#places.map((place) => ({
            slug: place.dataset.libraryPick,
            name: place.title,
            artwork: place.querySelector('[data-library-artwork]'),
        }))
        this.#dialog.querySelector('[data-library-tray]').dataset.libraryTray = this.#controls.querySelector('[data-library-places]').dataset.libraryPlaces
        this.#dialog.querySelector('[data-library-search]').value = ''
        this.#dialog.querySelector('[data-library-choices]').replaceChildren()
        this.#updatePicks()
        this.#search()
    }

    /**
     * Puts the picked titles on the card.
     */
    finishChoosing() {
        const titles = this.#picks.map(({ slug }) => slug)

        if (titles.join('.') !== this.#order.join('.')) {
            this.#change({ titles })
        }
    }

    /**
     * Adds or removes the title of a row.
     *
     * @param {HTMLElement} row
     */
    #toggle(row) {
        const slug = row.dataset.libraryChoice
        const place = this.#picks.findIndex((pick) => pick.slug === slug)

        if (place >= 0) {
            this.#picks.splice(place, 1)
        } else if (this.#picks.length < LibraryCardEditor.#maximumTitles) {
            this.#picks.push({
                slug,
                name: row.querySelector('[data-library-name]').textContent,
                artwork: row.querySelector('[data-library-artwork]'),
            })
        }

        this.#updatePicks()
    }

    /**
     * Shows the picked titles in the tray and the list.
     */
    #updatePicks() {
        const tray = this.#dialog.querySelector('[data-library-tray]')
        const template = this.#dialog.querySelector('[data-library-tray-item]')

        tray.replaceChildren(...Array.from({ length: LibraryCardEditor.#maximumTitles }, (_, place) => {
            const pick = this.#picks[place]
            const item = template.content.firstElementChild.cloneNode(true)
            const button = item.querySelector('[data-library-remove]')

            if (!pick) {
                const emptyPlace = document.createElement('div')
                emptyPlace.dataset.libraryEmpty = ''
                item.replaceChildren(emptyPlace)

                return item
            }

            button.title = button.ariaLabel = this.#dialog.dataset.removeLabel.replace(':x', pick.name)
            item.prepend(pick.artwork.cloneNode(true))

            return item
        }))

        this.#updateRows()
    }

    /**
     * Marks the rows of the picked titles.
     */
    #updateRows() {
        const slugs = new Set(this.#picks.map(({ slug }) => slug))
        const isFull = slugs.size >= LibraryCardEditor.#maximumTitles

        for (const row of this.#dialog.querySelectorAll('[data-library-choice]')) {
            const isPicked = slugs.has(row.dataset.libraryChoice)
            row.ariaChecked = String(isPicked)
            row.disabled = isFull && !isPicked
        }
    }

    /**
     * Shows the titles that match the search.
     */
    async #search() {
        const list = this.#dialog.querySelector('[data-library-choices]')
        const page = await this.#loadPage(1)

        if (page !== null) {
            list.replaceChildren(page)
            list.scrollTop = 0
            this.#listChanged(list)
        }
    }

    /**
     * Continues the list once its end comes near.
     *
     * @param {HTMLElement} list
     */
    #listChanged(list) {
        this.#updateRows()
        this.#observer?.disconnect()

        const end = list.querySelector('[data-library-next-page]')

        if (!end) {
            return
        }

        this.#observer = new IntersectionObserver(async ([entry]) => {
            if (!entry.isIntersecting) {
                return
            }

            this.#observer.disconnect()
            const page = await this.#loadPage(end.dataset.libraryNextPage)

            if (page !== null) {
                end.replaceWith(page)
                this.#listChanged(list)
            }
        }, { root: list, rootMargin: '400px' })
        this.#observer.observe(end)
    }

    /**
     * Returns a page of the user's titles.
     *
     * @param {number|string} page
     * @returns {Promise<DocumentFragment|null>}
     */
    async #loadPage(page) {
        const request = ++this.#request
        const query = new URLSearchParams({ kind: this.#choice.kind, page })
        const search = this.#dialog.querySelector('[data-library-search]').value.trim()

        if (this.#choice.status !== '') {
            query.set('status', this.#choice.status)
        }

        if (search !== '') {
            query.set('query', search)
        }

        try {
            const response = await fetch(`${this.#dialog.dataset.libraryTitlesUrl}?${query}`, { headers: { Accept: 'text/html' } })
            const markup = response.ok ? await response.text() : null

            return markup === null || request !== this.#request ? null : document.createRange().createContextualFragment(markup)
        } catch (error) {
            console.error(error)
            return null
        }
    }

    // MARK: - Saving

    /**
     * Remembers the choice for the next card.
     */
    async save() {
        try {
            const response = await fetch(this.#dialog.dataset.libraryCardUrl, {
                method: 'PUT',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: JSON.stringify({ library: this.text }),
            })

            if (!response.ok) {
                throw new Error(`The card wasn't saved (${response.status}).`)
            }
        } catch (error) {
            console.error(error)
        }
    }
}
