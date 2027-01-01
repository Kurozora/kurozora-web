import Motion from '../motion'
import LibraryList from './LibraryList'
import LibraryRow from './LibraryRow'
import LibrarySwiping from './LibrarySwiping'

export default class LibraryPages {
    #swiping
    #isNarrowed
    #rows = new Map()
    #retryDelay = 5000
    #retryTimer = null
    #turnDuration = 300
    #springSpeed = 0.025
    #flickSpeed = 0.3
    #resistance = 0.55
    #restDistance = 0.001
    #isDisconnected = false

    /**
     * The place between the pages while they move, or null when a page is at rest.
     *
     * @type {?number}
     */
    #position = null

    /**
     * The place the pages were at when a swipe started.
     *
     * @type {number}
     */
    #grabbedPosition = 0

    /**
     * The index of the page that opens once the movement ends.
     *
     * @type {?number}
     */
    #target = null

    /**
     * The request for the next frame of the movement.
     *
     * @type {number}
     */
    #frame = 0

    /**
     * The first load of the copy.
     *
     * @type {Promise}
     */
    loading

    /**
     * The slugs a search or filter left, null without one and undefined until they are known.
     *
     * @type {Set|null|undefined}
     */
    matches

    /**
     * The element that holds the pages.
     *
     * @type {HTMLElement}
     */
    element

    /**
     * The list of each page.
     *
     * @type {LibraryList[]}
     */
    lists

    /**
     * The list of the open page.
     *
     * @type {LibraryList}
     */
    open

    constructor(library, element, copy, address) {
        this.library = library
        this.element = element
        this.copy = copy
        this.address = address
        this.rules = JSON.parse(element.dataset.libraryRules)
        this.typeNames = JSON.parse(element.dataset.libraryTypeNames)
        this.#readMatches(element)
        this.lists = [...element.querySelectorAll('[data-library-page]')].map((page) => new LibraryList(this, page))
        this.open = this.lists.find(({ isOpen }) => isOpen)
        this.#swiping = new LibrarySwiping(this)
    }

    /**
     * Draws the open list and loads the copy.
     */
    start() {
        this.open.start()
        this.loading = this.#load()
    }

    /**
     * Whether the titles and the ones a search left are known.
     *
     * @returns {boolean}
     */
    get isReady() {
        return this.copy.isLoaded && this.matches !== undefined
    }

    /**
     * Whether every status is in one list.
     *
     * @returns {boolean}
     */
    get isSingleList() {
        return this.open.status === null
    }

    /**
     * How far below the top of the screen the lists start once the page is scrolled.
     *
     * @returns {number}
     */
    get stickyTop() {
        return parseFloat(getComputedStyle(this.element).scrollMarginTop)
    }

    // MARK: - Loading
    async #load() {
        if (!this.copy.isLoaded) {
            await this.copy.restore()

            if (this.copy.isLoaded) {
                await this.#findMatches()
                this.update()
            }
        }

        await this.refresh()
    }

    /**
     * Shows what changed since the last visit.
     *
     * @param {boolean} isForced
     */
    async refresh(isForced = false) {
        clearTimeout(this.#retryTimer)

        try {
            const changed = await this.copy.refresh(isForced)

            if (changed !== null) {
                await this.#findMatches()
                this.update(changed)
            }
        } catch (error) {
            console.error('Loading the library failed:', error)

            if (!this.isReady && !this.#isDisconnected) {
                this.#retryTimer = setTimeout(() => this.refresh(), this.#retryDelay)
            }
        }
    }

    /**
     * Draws the lists from the copy.
     *
     * @param {Set} changed
     */
    update(changed = new Set()) {
        if (this.#isDisconnected || !this.isReady) {
            return
        }

        for (const list of this.lists) {
            list.update(changed)
        }

        this.library.titlesChanged()
    }

    disconnect() {
        this.#isDisconnected = true
        cancelAnimationFrame(this.#frame)
        clearTimeout(this.#retryTimer)
        this.#swiping.disconnect()

        for (const list of this.lists) {
            list.disconnect()
        }
    }

    // MARK: - Searching
    #readMatches(element) {
        if (this.library.searchesCopy) {
            this.matches = this.copy.isLoaded ? this.library.search.matches(this.copy) : undefined
            return
        }

        const matches = element.querySelector('[data-library-matches]')

        this.#isNarrowed = element.hasAttribute('data-is-narrowed')
        this.matches = matches ? new Set(JSON.parse(matches.textContent)) : this.#isNarrowed ? undefined : null
    }

    /**
     * Lists the titles that a search in the browser leaves.
     */
    search() {
        this.matches = this.library.search.matches(this.copy)
        this.update()
    }

    /**
     * Finds the titles that the search leaves of the ones the browser keeps.
     */
    async #findMatches() {
        if (this.library.searchesCopy) {
            this.matches = this.library.search.matches(this.copy)
            return
        }

        if (!this.#isNarrowed || !this.library.isGuest) {
            return
        }

        const { component } = this.library
        const matches = await component.guestMatches(this.copy.slugs)

        // A newer search replaces the component.
        if (component === this.library.component) {
            this.matches = new Set(matches)
        }
    }

    /**
     * Keeps the drawn lists after a search, filter or order replaced the page around them.
     *
     * @param {HTMLElement} element
     */
    adopt(element) {
        this.finish()
        this.#readMatches(element)
        element.replaceWith(this.element)

        for (const list of this.lists) {
            const page = element.querySelector(`[data-library-page="${list.status ?? ''}"]`)

            list.order = page.dataset.libraryOrder

            if (page.hasAttribute('data-is-open') && list !== this.open) {
                this.open.close()
                list.open()
                this.open = list
            }
        }

        if (this.isReady) {
            this.update()
        } else {
            this.refresh()
        }
    }

    // MARK: - Drawing
    /**
     * Draws the titles near the screen.
     */
    draw() {
        for (const list of this.lists) {
            if (list.isOpen || list.isBeside) {
                list.draw()
            }
        }
    }

    /**
     * Shows the lists in the displays that are chosen now.
     */
    renderDisplays() {
        this.finish()
        this.update()
    }

    /**
     * Returns the rows of a layout.
     *
     * @param {number} layout
     * @returns {LibraryRow}
     */
    rows(layout) {
        if (!this.#rows.has(layout)) {
            const template = this.element.querySelector(`template[data-library-template="${layout}"]`)

            this.#rows.set(layout, new LibraryRow(template, this.library.isOwner))
        }

        return this.#rows.get(layout)
    }

    /**
     * Returns the titles of the columns for a list that becomes a table.
     *
     * @returns {HTMLElement}
     */
    newColumns() {
        return this.element.querySelector('template[data-library-columns-template]').content.firstElementChild.cloneNode(true)
    }

    // MARK: - Turning pages
    /**
     * Whether the pages can be swiped.
     *
     * @returns {boolean}
     */
    get isSwipeable() {
        return this.lists.length > 1 && !this.library.root.matches('[data-selecting], [data-moving-titles]')
    }

    /**
     * Whether a page is on its way.
     *
     * @returns {boolean}
     */
    get isMoving() {
        return this.#position !== null
    }

    /**
     * The index of the page the lists slide to.
     *
     * @returns {?number}
     */
    get target() {
        return this.#target
    }

    get #openIndex() {
        return this.lists.indexOf(this.open)
    }

    get #width() {
        return this.element.clientWidth
    }

    /**
     * Slides to the list of a status past the ones in between.
     *
     * @param {number} status
     */
    show(status) {
        const target = this.lists.findIndex((list) => list.status === status)
        const start = this.#position ?? this.#openIndex

        if (target === (this.#target ?? this.#openIndex)) {
            return
        }

        if (Motion.isReduced) {
            this.#target = target
            this.#position ??= start
            this.finish()
            return
        }

        this.#animate(target, (elapsed) => (start - target) * (1 - this.#ease(Math.min(1, elapsed / this.#turnDuration))))
    }

    #ease(progress) {
        return progress < 0.5 ? 4 * progress ** 3 : 1 - (2 - 2 * progress) ** 3 / 2
    }

    /**
     * Stops the pages under a finger.
     */
    grab() {
        cancelAnimationFrame(this.#frame)
        this.#grabbedPosition = this.#position ?? this.#openIndex
        this.#target = null
    }

    /**
     * Moves the pages along with a finger.
     *
     * @param {number} distance
     */
    drag(distance) {
        const last = this.lists.length - 1
        const { start, end } = this.#reach
        const position = Math.min(end, Math.max(start, this.#grabbedPosition + distance / this.#width))
        const overshoot = position - Math.min(last, Math.max(0, position))

        this.#move(position - overshoot + Math.sign(overshoot) * this.#resist(Math.abs(overshoot)))
    }

    /**
     * The places a swipe can reach.
     *
     * @returns {{start: number, end: number}}
     */
    get #reach() {
        const page = Math.round(this.#grabbedPosition)

        return { start: page - 1, end: page + 1 }
    }

    #resist(overshoot) {
        return 1 - 1 / (overshoot * this.#resistance + 1)
    }

    /**
     * Lets the pages go and opens the one the swipe was heading for.
     *
     * @param {number} speed
     */
    release(speed) {
        if (!this.isMoving) {
            return
        }

        const position = this.#position
        const { start, end } = this.#reach
        const heading = speed > this.#flickSpeed ? Math.ceil(position) : speed < -this.#flickSpeed ? Math.floor(position) : Math.round(position)
        const target = Math.min(this.lists.length - 1, end, Math.max(0, start, heading))
        const distance = position - target

        if (Motion.isReduced) {
            this.#target = target
            this.finish()
            return
        }

        // Going faster than this would shoot past the page.
        const limit = this.#springSpeed * Math.abs(distance)
        const pace = Math.min(limit, Math.max(-limit, speed / this.#width)) + this.#springSpeed * distance

        this.#animate(target, (elapsed) => (distance + pace * elapsed) * Math.exp(-this.#springSpeed * elapsed))
    }

    /**
     * Moves the pages every frame until nothing of the distance is left.
     *
     * @param {number} target
     * @param {Function} remainingDistance
     */
    #animate(target, remainingDistance) {
        let start = null

        const step = (now) => {
            start ??= now

            const distance = remainingDistance(now - start)

            if (Math.abs(distance) < this.#restDistance) {
                this.finish()
                return
            }

            this.#move(target + distance)
            this.#frame = requestAnimationFrame(step)
        }

        cancelAnimationFrame(this.#frame)
        this.#target = target
        this.#position ??= this.#openIndex
        this.#frame = requestAnimationFrame(step)
    }

    /**
     * Shows the pages at a place between them.
     *
     * @param {number} position
     */
    #move(position) {
        const width = this.#width
        const openDistance = (this.#openIndex - position) * width

        this.#position = position
        this.element.setAttribute('data-is-sliding', '')

        for (const [index, list] of this.lists.entries()) {
            const isInView = Math.abs(index - position) < 1

            if (list !== this.open && list.isBeside !== isInView) {
                isInView ? this.#place(list) : list.rest()
            }

            if (list === this.open || isInView) {
                list.slide((index - position) * width)
            }
        }

        this.#slideFooter(openDistance)
        this.library.statusBar.setPosition(position)
    }

    /**
     * The scroll offset at which the lists reach the page header.
     *
     * @returns {number}
     */
    get startOffset() {
        return Math.round(this.element.getBoundingClientRect().top + window.scrollY - this.stickyTop)
    }

    /**
     * Draws a list beside the open one, as deep as it was left.
     *
     * @param {LibraryList} list
     */
    #place(list) {
        const { startOffset } = this

        list.appear(Math.min(window.scrollY, startOffset))

        const pages = this.element.getBoundingClientRect()
        const rest = (this.#footer?.getBoundingClientRect().bottom ?? pages.bottom) - pages.bottom
        const height = pages.top + window.scrollY + Math.max(list.element.offsetHeight, window.innerHeight - this.stickyTop) + rest

        list.offset = Math.max(0, Math.min(list.offset, height - window.innerHeight))
    }

    get #footer() {
        return document.querySelector('[data-site-footer]')
    }

    /**
     * Moves the footer out of the way of the page that comes in.
     *
     * @param {number} distance
     */
    #slideFooter(distance) {
        const footer = this.#footer?.firstElementChild

        if (footer) {
            footer.parentElement.style.overflowX = 'clip'
            footer.style.transform = `translateX(${distance}px)`
        }
    }

    #restFooter() {
        const footer = this.#footer

        footer?.style.removeProperty('overflow-x')
        footer?.firstElementChild?.style.removeProperty('transform')
    }

    /**
     * Ends the movement and opens the page it was heading for.
     */
    finish() {
        if (!this.isMoving) {
            return
        }

        const { open: previous } = this
        const last = this.lists.length - 1
        const list = this.lists[this.#target ?? Math.min(last, Math.max(0, Math.round(this.#position)))]

        cancelAnimationFrame(this.#frame)

        if (list !== previous && !list.isBeside) {
            this.#place(list)
        }

        const { offset } = list

        this.#position = null
        this.#target = null
        this.element.removeAttribute('data-is-sliding')
        this.#restFooter()

        if (list === previous) {
            this.#rest()
            this.library.statusBar.connect()
            return
        }

        this.library.statusBar.glide(() => {
            previous.close()
            this.#rest()
            list.open()
            this.open = list
            window.scrollTo({ top: offset, behavior: 'instant' })
            list.draw()
        })
        this.library.pageOpened()
    }

    #rest() {
        for (const list of this.lists) {
            list.rest()
        }
    }
}
