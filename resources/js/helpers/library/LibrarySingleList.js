import LibraryRow from './LibraryRow'
import LibraryStatusStrip from './LibraryStatusStrip'

export default class LibrarySingleList {
    /**
     * What each list remembers between visits by address.
     *
     * @type {Map}
     */
    static #memories = new Map()

    #library
    #copy
    #rows
    #strip
    #order
    #matches
    #sections
    #memory
    #stickyTop
    #margin = 900
    #groupSize = 10
    #keptGroups = 3
    #maximumPasses = 5
    #fallbackHeight = 160
    #retryDelay = 5000
    #retryTimer = null
    #itemSelector = '[data-library-item]'
    #resizeObserver = new ResizeObserver(() => this.#onResize())

    /**
     * The drawn rows waiting for their new place by slug.
     *
     * @type {Map}
     */
    #pool = new Map()

    /**
     * The width the titles were laid out in.
     *
     * @type {number}
     */
    #width = 0

    /**
     * The row being dragged.
     *
     * @type {?HTMLElement}
     */
    #heldRow = null

    /**
     * Whether the list left the page.
     *
     * @type {boolean}
     */
    #isDisconnected = false

    /**
     * The first load of the copy.
     *
     * @type {Promise}
     */
    loading

    /**
     * The element that holds the sections.
     *
     * @type {HTMLElement}
     */
    element

    constructor(library, copy) {
        const { root } = library
        const matches = root.querySelector('[data-library-matches]')

        this.#library = library
        this.#copy = copy
        this.element = root.querySelector('[data-library-sections]')
        this.#rows = new LibraryRow(root.querySelector('template[data-library-template]'), library.isOwner)
        this.#order = this.element.dataset.libraryOrder
        this.#matches = matches ? new Set(JSON.parse(matches.textContent)) : null
        this.#memory = this.#memoryOf(root.dataset.libraryTitlesUrl)
        this.#stickyTop = this.#measureStickyTop()
        this.#strip = new LibraryStatusStrip(root.querySelector('[data-library-strip]'), (status) => this.scrollTo(status))
        this.#sections = [...this.element.querySelectorAll('[data-library-section]')].map((element) => this.#adoptSection(element))

        this.element.addEventListener('click', (event) => this.#onClick(event))
        this.#start()
        this.loading = this.#load()
    }

    #memoryOf(address) {
        if (!LibrarySingleList.#memories.has(address)) {
            LibrarySingleList.#memories.set(address, { folded: new Set(), signature: null, columnCount: 1, heights: new Map(), lineHeight: null })
        }

        return LibrarySingleList.#memories.get(address)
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

    get isLoaded() {
        return this.#copy.isLoaded
    }

    /**
     * Whether no title is listed.
     *
     * @returns {boolean}
     */
    get isEmpty() {
        return this.#sections.every(({ count }) => count === 0)
    }

    // MARK: - Loading
    #start() {
        const { position } = this
        const opened = this.element.dataset.libraryOpened

        if (this.isLoaded) {
            this.#arrange()
        }

        this.#render(position)
        this.element.removeAttribute('data-library-opened')

        if (opened !== undefined && window.scrollY === 0) {
            this.scrollTo(Number(opened))
        }

        this.#resizeObserver.observe(this.element)
    }

    async #load() {
        if (!this.isLoaded) {
            await this.#copy.restore()

            if (this.isLoaded) {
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
            const changed = await this.#copy.refresh(isForced)

            if (changed !== null) {
                this.update(changed)
            }
        } catch (error) {
            console.error('Loading the library failed:', error)

            if (!this.isLoaded && !this.#isDisconnected) {
                this.#retryTimer = setTimeout(() => this.refresh(), this.#retryDelay)
            }
        }
    }

    /**
     * Draws the list from the copy.
     *
     * @param {Set} changed
     */
    update(changed = new Set()) {
        if (this.#isDisconnected || !this.isLoaded) {
            return
        }

        const { position } = this

        this.#arrange()
        this.#render(position, changed)
        this.#library.titlesChanged()
    }

    disconnect() {
        this.#isDisconnected = true
        this.#resizeObserver.disconnect()
        clearTimeout(this.#retryTimer)
    }

    #arrange() {
        const arranged = this.#copy.arrange(this.#order, this.#matches)

        for (const section of this.#sections) {
            section.slugs = arranged.get(section.status) ?? []
            section.count = section.slugs.length
        }
    }

    // MARK: - Layout
    #render(position, changed = new Set()) {
        const focused = this.element.contains(document.activeElement) ? document.activeElement : null

        this.#width = this.element.getBoundingClientRect().width
        this.#stickyTop = this.#measureStickyTop()
        this.#collectRows(changed)
        this.#measureColumns()
        this.#layOut()
        this.#restorePosition(position)
        this.#pool.clear()

        if (focused?.isConnected && focused !== document.activeElement) {
            focused.focus({ preventScroll: true })
        }
    }

    /**
     * Returns how far below the top of the screen the headers are pinned.
     *
     * @returns {number}
     */
    #measureStickyTop() {
        return parseFloat(getComputedStyle(this.element.querySelector('[data-library-header]')).top)
    }

    #collectRows(changed) {
        for (const row of this.element.querySelectorAll(this.#itemSelector)) {
            if (!changed.has(row.dataset.libraryItem)) {
                this.#pool.set(row.dataset.libraryItem, row)
            }
        }
    }

    #measureColumns() {
        const { root } = this.#library
        const signature = [this.#width, root.dataset.libraryDisplay, root.hasAttribute('data-selecting')].join('|')

        if (this.#memory.signature === signature) {
            return
        }

        const probe = this.#emptyGroup()

        this.element.append(probe)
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
        for (const group of this.element.querySelectorAll('[data-library-group]')) {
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
        const heights = new Map([...this.element.querySelectorAll('[data-library-group]')]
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

        this.#strip.render(new Set(this.#sections.filter(({ count }) => count > 0).map(({ status }) => status)))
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
        const group = this.element.querySelector('[data-library-group]').cloneNode(false)

        group.removeAttribute('style')

        return group
    }

    #renderHeader(section) {
        const label = section.element.querySelector('[data-library-section-count]')
        const isFolded = this.#memory.folded.has(section.status)

        section.element.hidden = section.count === 0
        section.element.toggleAttribute('data-folded', isFolded)
        section.element.querySelector('[data-library-fold]').setAttribute('aria-expanded', String(!isFolded))
        label.textContent = (section.count === 1 ? label.dataset.oneLabel : label.dataset.manyLabel)
            .replace('__count__', section.count.toLocaleString())
    }

    #onResize() {
        const { width } = this.element.getBoundingClientRect()

        if (width > 0 && width !== this.#width) {
            this.settle()
        }
    }

    // MARK: - Drawing
    /**
     * Draws the titles near the screen.
     */
    draw() {
        if (this.#isDisconnected) {
            return
        }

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
        const additions = []
        const removals = []

        for (const section of this.#openSections) {
            let { top } = section.list.getBoundingClientRect()

            for (const group of section.groups) {
                const bottom = top + group.height
                const distance = Math.max(-this.#margin - bottom, top - window.innerHeight - this.#margin)

                if (distance <= 0 && !group.isFilled) {
                    additions.push({ section, group, isAbove: Math.round(bottom) <= this.#stickyTop })
                } else if (group.isFilled && this.isLoaded && distance > this.#keptGroups * group.height && !this.#isKept(group)) {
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

        this.#library.rowsAdded(rows)

        return group.isComplete
    }

    #newRow(slug) {
        const title = this.#copy.title(slug)

        return title === null ? null : this.#rows.create(title, this.#copy.images)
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

        if (Math.abs(shift) >= 1) {
            window.scrollBy({ top: shift, behavior: 'instant' })
        }
    }

    // MARK: - Position
    /**
     * The titles on screen and where they are.
     *
     * @returns {Object[]}
     */
    get position() {
        if (this.element.getBoundingClientRect().top >= this.#stickyTop) {
            return []
        }

        return [...this.element.querySelectorAll(this.#itemSelector)]
            .map((row) => ({ slug: row.dataset.libraryItem, rect: row.getBoundingClientRect() }))
            .filter(({ rect }) => rect.height > 0 && rect.bottom > this.#stickyTop && rect.top < window.innerHeight)
            .map(({ slug, rect }) => ({ slug, top: rect.top }))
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
                const shift = row.getBoundingClientRect().top - top

                if (Math.abs(shift) >= 1) {
                    window.scrollBy({ top: shift, behavior: 'instant' })
                }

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
        this.#library.titlesChanged()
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
        const slugs = this.#sections.flatMap(({ slugs }) => slugs)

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
