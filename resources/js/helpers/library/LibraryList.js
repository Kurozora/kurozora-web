import LibraryDisplay from './LibraryDisplay'
import LibraryRow from './LibraryRow'
import LibraryStatusStrip from './LibraryStatusStrip'

export default class LibraryList {
    /**
     * What each list remembers between visits by library and status.
     *
     * @type {Map}
     */
    static #memories = new Map()

    #pages
    #copy
    #strip
    #sections
    #memory
    #stickyTop
    #margin = 900
    #groupSize = 10
    #keptGroups = 3
    #maximumPasses = 5
    #fallbackHeight = 160
    #itemSelector = '[data-library-item]'
    #partSelector = '[data-library-summary],[data-library-items] > [data-library-header], [data-library-groups], [data-library-blank]'
    #resizeObserver = new ResizeObserver(() => this.#onResize())

    /**
     * The drawn rows waiting for their new place by slug.
     *
     * @type {Map}
     */
    #pool = new Map()

    /**
     * The titles that changed while the list was out of view.
     *
     * @type {Set}
     */
    #changed = new Set()

    /**
     * The width the titles were laid out in.
     *
     * @type {number}
     */
    #width = 0

    /**
     * The distance between the top of the pages and a list beside the open one.
     *
     * @type {number}
     */
    #top = 0

    /**
     * The row being dragged.
     *
     * @type {?HTMLElement}
     */
    #heldRow = null

    /**
     * The titles on screen and the scroll offset the list was left at.
     *
     * @type {?{titles: Object[], offset: number}}
     */
    place = null

    /**
     * The status of the listed titles, or null when every status is listed.
     *
     * @type {?number}
     */
    status

    /**
     * The order of the titles.
     *
     * @type {string}
     */
    order

    /**
     * The page the titles are on.
     *
     * @type {HTMLElement}
     */
    element

    /**
     * The element that holds the sections.
     *
     * @type {HTMLElement}
     */
    items

    constructor(pages, element) {
        const { libraryPage, libraryOrder } = element.dataset
        const strip = element.querySelector('[data-library-strip]')

        this.#pages = pages
        this.#copy = pages.copy
        this.element = element
        this.items = element.querySelector('[data-library-items]')
        this.status = libraryPage === '' ? null : Number(libraryPage)
        this.order = libraryOrder
        this.#memory = this.#memoryOf(`${pages.library.kind}|${pages.address}|${libraryPage}`)
        this.#strip = strip ? new LibraryStatusStrip(strip, (status) => this.scrollTo(status)) : null
        this.#sections = [...this.items.querySelectorAll('[data-library-section]')].map((section) => this.#adoptSection(section))
        this.items.addEventListener('click', (event) => this.#onClick(event))
    }

    #memoryOf(key) {
        if (!LibraryList.#memories.has(key)) {
            LibraryList.#memories.set(key, { folded: new Set(), signature: null, columnCount: 1, heights: new Map(), lineHeight: null })
        }

        return LibraryList.#memories.get(key)
    }

    /**
     * Returns the section an element shows with the titles already in it.
     *
     * @param {HTMLElement} element
     * @returns {Object}
     */
    #adoptSection(element) {
        const list = element.querySelector('[data-library-groups]')

        return {
            element,
            list,
            slugs: [...list.querySelectorAll(this.#itemSelector)].map((row) => row.dataset.libraryItem),
            status: Number(element.dataset.librarySection),
            count: Number(element.dataset.librarySize),
            groups: [],
        }
    }

    get isOpen() {
        return this.element.hasAttribute('data-is-open')
    }

    get isBeside() {
        return this.element.hasAttribute('data-is-beside')
    }

    /**
     * Whether no title is listed.
     *
     * @returns {boolean}
     */
    get isEmpty() {
        return this.#sections.every(({ count }) => count === 0)
    }

    // MARK: - Drawing the page
    /**
     * Draws the page the browser opened.
     */
    start() {
        const { libraryOpened: opened, libraryPart: part } = this.element.dataset
        const position = part === undefined ? this.position : this.#drawnTitles

        this.#arrange()
        this.renderDisplay()
        this.#render(position)

        if (this.#pages.isReady) {
            this.element.removeAttribute('data-library-part')
        }

        this.element.removeAttribute('data-library-opened')

        if (opened !== undefined && window.scrollY === 0) {
            this.scrollTo(Number(opened))
        }

        this.#resizeObserver.observe(this.items)
    }

    /**
     * Draws the titles from the copy.
     *
     * @param {Set} changed
     */
    update(changed = new Set()) {
        if (!this.isOpen && !this.isBeside) {
            this.#changed = new Set([...this.#changed, ...changed])
            return
        }

        const position = this.element.hasAttribute('data-library-part') ? this.#drawnTitles : this.position

        this.element.removeAttribute('data-library-part')
        this.#arrange()
        this.renderDisplay()
        this.#render(position, changed)
    }

    disconnect() {
        this.#resizeObserver.disconnect()
    }

    #arrange() {
        if (!this.#pages.isReady) {
            return
        }

        const arranged = this.#copy.arrange(this.order, this.#pages.matches)

        for (const section of this.#sections) {
            section.slugs = arranged.get(section.status) ?? []
            section.count = section.slugs.length
        }
    }

    // MARK: - Beside the open list
    /**
     * Draws the list beside the open one, where it will be once it opens.
     *
     * @param {number} offset
     */
    appear(offset) {
        const { titles = [], offset: leftOffset } = this.place ?? {}
        const changed = this.#changed

        this.#changed = new Set()
        this.element.setAttribute('data-is-beside', '')
        this.offset = titles.length > 0 ? leftOffset : offset
        this.#arrange()
        this.renderDisplay()
        this.#render(titles, changed)
    }

    /**
     * The scroll offset the page gets once this list opens.
     *
     * @returns {number}
     */
    get offset() {
        return window.scrollY - this.#top
    }

    set offset(offset) {
        this.#top = window.scrollY - offset
        this.element.style.top = `${this.#top}px`
    }

    /**
     * Moves the content of the page sideways.
     *
     * @param {number} distance
     */
    slide(distance) {
        for (const part of this.element.querySelectorAll(this.#partSelector)) {
            part.style.transform = `translateX(${distance}px)`
        }
    }

    /**
     * Ends the movement and leaves the side of the open list.
     */
    rest() {
        this.element.removeAttribute('data-is-beside')
        this.element.style.removeProperty('top')

        for (const part of this.element.querySelectorAll(this.#partSelector)) {
            part.style.removeProperty('transform')
        }
    }

    /**
     * Opens the list.
     */
    open() {
        this.element.setAttribute('data-is-open', '')
        this.#resizeObserver.observe(this.items)
    }

    /**
     * Remembers where the list is and closes it.
     */
    close() {
        this.place = { titles: this.position, offset: window.scrollY }
        this.#resizeObserver.disconnect()
        this.element.removeAttribute('data-is-open')
    }

    // MARK: - Display
    /**
     * Swaps the rows when the list should be drawn in another display.
     */
    renderDisplay() {
        const { library, isReady } = this.#pages
        const { dataset } = this.element
        const value = library.displayValue(this)

        if (!isReady || dataset.libraryDisplay === value) {
            return
        }

        const previous = new LibraryDisplay(dataset.libraryDisplay)
        const display = new LibraryDisplay(value, this.#pages.rules)

        dataset.libraryDisplay = value

        if (!display.sharesRows(previous)) {
            this.#replaceLayout(display)
        }

        if (display.shownLayout === LibraryDisplay.table) {
            display.apply(this.items)
        }
    }

    #replaceLayout(display) {
        const isTable = display.shownLayout === LibraryDisplay.table

        this.items.removeAttribute('style')
        this.items.removeAttribute('data-shows-poster')
        this.items.toggleAttribute('data-library-table', isTable)

        for (const columns of this.items.querySelectorAll(':scope > [data-library-header], [data-library-section-columns]')) {
            columns.remove()
        }

        if (isTable) {
            this.items.dataset.libraryTable = this.#pages.library.kind
            this.#addColumns()
        }

        for (const group of this.items.querySelectorAll('[data-library-group]')) {
            group.replaceChildren()
            group.removeAttribute('style')
            group.toggleAttribute('data-library-grid', !isTable)

            if (!isTable) {
                group.dataset.libraryGrid = display.shownLayout === LibraryDisplay.compact ? 'compact' : 'wide'
            }
        }
    }

    #addColumns() {
        if (this.status !== null) {
            this.items.prepend(this.#pages.newColumns())
            return
        }

        for (const { element } of this.#sections) {
            element.querySelector('[data-library-header]').append(this.#pages.newColumns())
        }
    }

    // MARK: - Layout
    #render(position, changed = new Set()) {
        const focused = this.element.contains(document.activeElement) ? document.activeElement : null

        this.#renderEmptyState()
        this.#renderTypes()
        this.#width = this.items.getBoundingClientRect().width
        this.#stickyTop = this.#pages.stickyTop
        this.#collectRows(changed)

        if (!this.isEmpty) {
            this.#measureColumns()
        }

        this.#layOut()
        this.#restorePosition(position)
        this.#pool.clear()

        if (focused?.isConnected && focused !== document.activeElement) {
            focused.focus({ preventScroll: true })
        }
    }

    #renderEmptyState() {
        const { isEmpty } = this
        const template = this.element.querySelector('[data-library-blank] > template')

        this.element.toggleAttribute('data-is-empty', isEmpty)

        if (isEmpty && template) {
            template.replaceWith(template.content.cloneNode(true))
        }
    }

    /**
     * Lists how many titles there are of each type.
     */
    #renderTypes() {
        const label = this.element.querySelector('[data-library-types]')

        if (!label || !this.#copy.isLoaded) {
            return
        }

        const counts = this.#copy.typeCounts(this.status)

        label.textContent = Object.entries(this.#pages.typeNames)
            .filter(([type]) => counts.has(type))
            .map(([type, name]) => `${counts.get(type)} ${name}`)
            .join(', ')
    }

    #collectRows(changed) {
        for (const row of this.items.querySelectorAll(this.#itemSelector)) {
            if (!changed.has(row.dataset.libraryItem)) {
                this.#pool.set(row.dataset.libraryItem, row)
            }
        }
    }

    #measureColumns() {
        const { root } = this.#pages.library
        const signature = [this.#width, this.element.dataset.libraryDisplay, root.hasAttribute('data-selecting')].join('|')

        if (this.#memory.signature === signature) {
            return
        }

        const probe = this.#emptyGroup()

        this.items.append(probe)
        this.#memory.signature = signature
        this.#memory.columnCount = Number(getComputedStyle(probe).getPropertyValue('--library-columns')) || 1
        this.#memory.heights.clear()
        probe.remove()
        this.#memory.lineHeight = this.#measureLine()
    }

    /**
     * Returns the height of a line of titles on screen.
     *
     * @returns {?number}
     */
    #measureLine() {
        for (const group of this.items.querySelectorAll('[data-library-group]')) {
            const { height } = group.getBoundingClientRect()

            if (height > 0 && group.childElementCount > 0 && group.style.height === '') {
                return height / this.#lineCount(group.childElementCount)
            }
        }

        return null
    }

    #lineCount(count) {
        return Math.ceil(count / this.#memory.columnCount)
    }

    #layOut() {
        const { columnCount } = this.#memory
        const size = Math.ceil(this.#groupSize / columnCount) * columnCount
        const heights = new Map([...this.items.querySelectorAll('[data-library-group]')]
            .filter((group) => group.style.height === '')
            .map((group) => [group, group.getBoundingClientRect().height]))

        for (const section of this.#sections) {
            const elements = [...section.list.children]
            const groupCount = Math.ceil(section.count / size)

            this.#renderHeader(section)
            section.groups = Array.from({ length: groupCount }, (_, index) => {
                const start = index * size
                const count = Math.min(size, section.count - start)
                const element = elements[index] ?? section.list.appendChild(this.#emptyGroup())

                return this.#layOutGroup(section, { element, start, count, slugs: section.slugs.slice(start, start + count) }, heights.get(element))
            })

            for (const element of elements.slice(Math.max(1, groupCount))) {
                element.remove()
            }

            if (groupCount === 0) {
                elements[0].replaceChildren()
                elements[0].style.height = ''
            }
        }

        this.#strip?.render(new Set(this.#sections.filter(({ count }) => count > 0).map(({ status }) => status)))
    }

    /**
     * Prepares a group and keeps its rows when they are still the right ones.
     *
     * @param {Object} section
     * @param {Object} group
     * @param {number|undefined} drawnHeight
     * @returns {Object}
     */
    #layOutGroup(section, group, drawnHeight) {
        const { element, slugs, count } = group
        const { heights, lineHeight } = this.#memory
        const drawn = [...element.children]

        group.key = `${slugs[0]}|${slugs.at(-1)}|${count}`
        group.isComplete = slugs.length === count
        group.isFilled = group.isComplete && element.style.height === '' && drawn.length === count
            && drawn.every((row, index) => row === this.#pool.get(slugs[index]))
        group.height = (group.isComplete ? heights.get(group.key) : undefined) ?? this.#lineCount(count) * (lineHeight ?? this.#fallbackHeight)
        element.toggleAttribute('data-is-last', group.start + count === section.count)

        if (group.isFilled) {
            this.#numberRows(section, group)

            if (drawnHeight > 0) {
                group.height = drawnHeight
                heights.set(group.key, drawnHeight)
            }
        } else {
            this.#empty(group)
        }

        return group
    }

    #empty(group) {
        const height = `${group.height}px`

        if (group.element.childElementCount > 0) {
            group.element.replaceChildren()
        }

        if (group.element.style.height !== height) {
            group.element.style.height = height
        }

        group.isFilled = false
    }

    #emptyGroup() {
        const group = this.items.querySelector('[data-library-group]').cloneNode(false)

        group.removeAttribute('style')

        return group
    }

    #renderHeader(section) {
        const label = section.element.querySelector('[data-library-section-count]')

        if (!label) {
            return
        }

        const isFolded = this.#memory.folded.has(section.status)

        section.element.hidden = section.count === 0
        section.element.toggleAttribute('data-folded', isFolded)
        section.element.querySelector('[data-library-fold]').setAttribute('aria-expanded', String(!isFolded))
        label.textContent = (section.count === 1 ? label.dataset.oneLabel : label.dataset.manyLabel)
            .replace('__count__', section.count.toLocaleString())
    }

    #onResize() {
        const { width } = this.items.getBoundingClientRect()

        if (width > 0 && width !== this.#width) {
            this.settle()
        }
    }

    // MARK: - Drawing
    /**
     * Draws the titles near the screen.
     */
    draw() {
        for (let pass = 0; pass < this.#maximumPasses; pass++) {
            if (!this.#drawGroups()) {
                break
            }
        }
    }

    get #openSections() {
        return this.#sections.filter((section) => section.count > 0 && !this.#memory.folded.has(section.status))
    }

    /**
     * Draws the groups that came near the screen and empties the ones that left it.
     *
     * @returns {boolean}
     */
    #drawGroups() {
        const margin = this.isOpen ? this.#margin : 0
        const additions = []
        const removals = []

        for (const section of this.#openSections) {
            let { top } = section.list.getBoundingClientRect()

            for (const group of section.groups) {
                const bottom = top + group.height
                const distance = Math.max(-margin - bottom, top - window.innerHeight - margin)

                if (distance <= 0 && !group.isFilled) {
                    additions.push({ section, group, isAbove: Math.round(bottom) <= this.#stickyTop })
                } else if (group.isFilled && this.#pages.isReady && distance > this.#keptGroups * group.height && !this.#isKept(group)) {
                    removals.push(group)
                }

                top = bottom
            }
        }

        for (const group of removals) {
            this.#empty(group)
        }

        const filled = additions.filter(({ section, group }) => this.#fill(section, group))

        this.#measure(filled)

        return filled.length > 0
    }

    #isKept({ element }) {
        return element.contains(document.activeElement) || (this.#heldRow !== null && element.contains(this.#heldRow))
    }

    /**
     * Puts the rows of a group on the page.
     *
     * @param {Object} section
     * @param {Object} group
     * @returns {boolean}
     */
    #fill(section, group) {
        const rows = group.slugs.map((slug) => this.#pool.get(slug) ?? this.#newRow(slug)).filter((row) => row !== null)

        group.isFilled = true
        group.element.replaceChildren(...rows)
        this.#numberRows(section, group)

        if (group.isComplete) {
            group.element.style.height = ''
        }

        this.#pages.library.rowsAdded(rows)

        return group.isComplete
    }

    #newRow(slug) {
        const title = this.#copy.title(slug)
        const { shownLayout, titles } = new LibraryDisplay(this.element.dataset.libraryDisplay)

        return title === null ? null : this.#pages.rows(shownLayout).create(title, this.#copy.images, titles)
    }

    #numberRows(section, group) {
        for (const [index, row] of [...group.element.children].entries()) {
            row.setAttribute('role', 'listitem')
            row.setAttribute('aria-setsize', section.count)
            row.setAttribute('aria-posinset', group.start + index + 1)
        }
    }

    /**
     * Stores the heights of drawn groups and keeps the titles on screen in place.
     *
     * @param {Object[]} additions
     */
    #measure(additions) {
        const heights = additions.map(({ group }) => group.element.getBoundingClientRect().height)
        let shift = 0

        for (const [index, { group, isAbove }] of additions.entries()) {
            const height = heights[index]

            shift += isAbove ? height - group.height : 0
            group.height = height
            this.#memory.heights.set(group.key, height)
            this.#memory.lineHeight ??= height / this.#lineCount(group.count)
        }

        this.#scrollBy(shift)
    }

    // MARK: - Position
    /**
     * Scrolls the page, or moves a list that is beside the open one.
     *
     * @param {number} distance
     */
    #scrollBy(distance) {
        if (Math.abs(distance) < 1) {
            return
        }

        if (this.isOpen) {
            window.scrollBy({ top: distance, behavior: 'instant' })
        } else {
            this.offset += distance
        }
    }

    /**
     * The titles on screen, or the last one below the end of the list, and where they are.
     *
     * @returns {Object[]}
     */
    get position() {
        const { stickyTop } = this.#pages

        if (this.items.getBoundingClientRect().top >= stickyTop) {
            return []
        }

        const titles = this.#drawnTitles
        const shown = titles.filter(({ top, bottom }) => bottom > stickyTop && top < window.innerHeight)

        return shown.length > 0 ? shown : titles.slice(-1)
    }

    /**
     * The titles on the page and where they are.
     *
     * @returns {Object[]}
     */
    get #drawnTitles() {
        return [...this.items.querySelectorAll(this.#itemSelector)]
            .map((row) => ({ slug: row.dataset.libraryItem, rect: row.getBoundingClientRect() }))
            .filter(({ rect }) => rect.height > 0)
            .map(({ slug, rect }) => ({ slug, top: rect.top, bottom: rect.bottom }))
    }

    /**
     * Lays the titles out again and brings them back to a position.
     *
     * @param {Object[]} position
     */
    settle(position = this.position) {
        this.#render(position)
    }

    /**
     * Keeps the titles in place while something changes their heights.
     *
     * @param {Function} change
     */
    keepPosition(change) {
        const { position } = this

        change()
        this.settle(position)
    }

    /**
     * Scrolls the first title that is still listed back to where it was.
     *
     * @param {Object[]} position
     */
    #restorePosition(position) {
        const isShown = this.#restoreTitle(position)

        this.draw()

        if (isShown) {
            this.#restoreTitle(position)
        }
    }

    #restoreTitle(position) {
        for (const { slug, top } of position) {
            const section = this.#openSections.find(({ slugs }) => slugs.includes(slug))
            const group = section?.groups.find(({ slugs }) => slugs.includes(slug))

            if (!group) {
                continue
            }

            if (!group.isFilled && this.#fill(section, group)) {
                this.#measure([{ group, isAbove: false }])
            }

            const row = [...group.element.children].find((row) => row.dataset.libraryItem === slug)

            if (row) {
                this.#scrollBy(row.getBoundingClientRect().top - top)

                return true
            }
        }

        return false
    }

    /**
     * Scrolls to the section of a status.
     *
     * @param {number} status
     */
    scrollTo(status) {
        const section = this.#sections.find((section) => section.status === status)

        if (!section || section.count === 0) {
            return
        }

        for (let pass = 0; pass < this.#maximumPasses; pass++) {
            const offset = window.scrollY

            window.scrollBy({ top: section.element.getBoundingClientRect().top - this.#stickyTop, behavior: 'instant' })
            this.draw()

            if (Math.abs(window.scrollY - offset) < 1) {
                break
            }
        }
    }

    // MARK: - Folding
    #onClick(event) {
        const element = event.target.closest('[data-library-fold]')?.closest('[data-library-section]')
        const section = this.#sections.find((section) => section.element === element)

        if (!section) {
            return
        }

        if (!this.#memory.folded.delete(section.status)) {
            this.#memory.folded.add(section.status)
        }

        this.#renderHeader(section)

        if (section.element.getBoundingClientRect().top < this.#stickyTop) {
            this.scrollTo(section.status)
        }

        this.draw()
        this.#pages.library.titlesChanged()
    }

    // MARK: - Titles
    /**
     * The states of every title in the open sections by slug.
     *
     * @returns {Map}
     */
    get entries() {
        const isOn = (slug, state) => this.#copy.value(slug, state) === 1

        return new Map(this.#openSections.flatMap(({ slugs }) => slugs).map((slug) => [slug, {
            favorite: isOn(slug, 'favorite'),
            reminder: isOn(slug, 'reminder'),
            hidden: isOn(slug, 'hidden'),
        }]))
    }

    /**
     * Returns the distinct texts of every title in a column.
     *
     * @param {number} column
     * @returns {string[]}
     */
    texts(column) {
        const slugs = this.#sections.flatMap(({ slugs }) => slugs).filter((slug) => this.#copy.has(slug))

        return [...new Set(slugs.map((slug) => LibraryRow.text(this.#copy.title(slug), column)))]
    }

    /**
     * Returns the titles under a rectangle whose rows aren't on the page.
     *
     * @param {Object} rectangle
     * @returns {string[]}
     */
    covered({ left, top, right, bottom }) {
        const { columnCount } = this.#memory

        return this.#openSections.flatMap(({ groups }) => groups)
            .filter((group) => !group.isFilled)
            .flatMap((group) => {
                const rect = group.element.getBoundingClientRect()
                const lineHeight = rect.height / this.#lineCount(group.count)
                const columnWidth = rect.width / columnCount

                return group.slugs.filter((_, index) => {
                    const titleLeft = rect.left + index % columnCount * columnWidth
                    const titleTop = rect.top + Math.floor(index / columnCount) * lineHeight

                    return titleLeft < right && titleLeft + columnWidth > left && titleTop < bottom && titleTop + lineHeight > top
                })
            })
    }

    /**
     * Keeps the row being dragged on the page.
     *
     * @param {?HTMLElement} row
     */
    hold(row) {
        this.#heldRow = row
    }
}
