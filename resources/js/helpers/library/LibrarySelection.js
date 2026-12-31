export default class LibrarySelection {
    #library
    #itemSelector = '[data-library-item]'
    #dragThreshold = 5
    #states = ['favorite', 'reminder', 'hidden']

    /**
     * The slugs of the selected titles.
     *
     * @type {Set<string>}
     */
    #selected = new Set()

    /**
     * The states of every title in the list by slug.
     *
     * @type {?Map<string, {favorite: boolean, reminder: boolean, hidden: boolean}>}
     */
    #entries = null

    /**
     * The mouse drag that selects titles.
     *
     * @type {?{x: number, y: number, base: Set<string>, band: ?HTMLElement}}
     */
    #drag = null

    /**
     * Whether the click that ends a drag is ignored.
     *
     * @type {boolean}
     */
    #ignoresClick = false

    /**
     * The scroll position selecting started at.
     *
     * @type {number}
     */
    #startOffset = 0

    constructor(library) {
        this.#library = library

        document.addEventListener('click', (event) => this.#onClick(event), true)
        document.addEventListener('pointerdown', (event) => this.#onPointerDown(event))
        document.addEventListener('pointermove', (event) => this.#onPointerMove(event))
        document.addEventListener('pointerup', () => this.#endDrag())
        document.addEventListener('pointercancel', () => this.#endDrag())
    }

    get isActive() {
        return this.#library.root?.hasAttribute('data-selecting') ?? false
    }

    get slugs() {
        return [...this.#selected]
    }

    async begin() {
        const { root, component, singleList } = this.#library

        if (this.isActive || !this.#library.isOwner || !component) {
            return
        }

        this.#selected.clear()
        this.#entries = null
        this.#startOffset = window.scrollY
        root.toggleAttribute('data-dragging', this.#drag !== null)
        this.#keepPosition(() => root.setAttribute('data-selecting', ''))
        this.render()

        if (singleList) {
            if (!singleList.isLoaded) {
                await singleList.loading
            }

            this.keepListed()
            return
        }

        const entries = await component.entries()

        if (this.isActive && this.#library.root === root) {
            this.#entries = new Map(entries.map(([slug, ...states]) => [
                slug,
                Object.fromEntries(this.#states.map((state, index) => [state, states[index] === 1])),
            ]))
            this.render()
        }
    }

    end() {
        this.#keepPosition(() => this.#library.root?.removeAttribute('data-selecting'))
        this.#selected.clear()
        this.#entries = null
        this.render()
    }

    /**
     * Drops the titles the single list no longer shows from the selection.
     */
    keepListed() {
        if (!this.isActive || !this.#library.singleList?.isLoaded) {
            return
        }

        this.#entries = this.#library.singleList.entries
        this.#selected = new Set(this.slugs.filter((slug) => this.#entries.has(slug)))
        this.render()
    }

    /**
     * Keeps the titles where they are on screen while the page above them changes height.
     *
     * @param {Function} change
     */
    #keepPosition(change) {
        const items = this.#library.root?.querySelector('[data-library-items]')

        if (!items) {
            change()
            return
        }

        const { singleList } = this.#library
        const position = singleList?.position
        const offset = window.scrollY
        const top = items.getBoundingClientRect().top + offset

        change()

        const shift = items.getBoundingClientRect().top + window.scrollY - top

        window.scrollTo({ top: offset === 0 ? Math.min(this.#startOffset, Math.max(0, shift)) : offset + shift, behavior: 'instant' })
        singleList?.settle(position)
    }

    // MARK: - Rendering
    render() {
        const { root } = this.#library

        if (!root) {
            return
        }

        this.renderItems(root.querySelectorAll(this.#itemSelector))

        if (!this.#library.isOwner) {
            return
        }

        const count = this.#selected.size
        const selectAll = root.querySelector('[data-library-select-all]')
        const countLabel = root.querySelector('[data-library-count]')

        selectAll.textContent = this.#hasEverything ? selectAll.dataset.deselectLabel : selectAll.dataset.selectLabel
        selectAll.disabled = !this.#entries || this.#entries.size === 0
        countLabel.textContent = count > 0
            ? countLabel.dataset.countLabel.replace('__count__', count.toLocaleString())
            : countLabel.dataset.emptyLabel

        for (const label of root.querySelectorAll('[data-library-delete-label]')) {
            label.textContent = (count === 1 ? label.dataset.oneLabel : label.dataset.manyLabel).replace('__count__', count.toLocaleString())
        }

        for (const button of root.querySelectorAll('[data-library-needs-selection]')) {
            button.disabled = count === 0 || !this.#entries
        }

        for (const option of root.querySelectorAll('[data-library-batch]')) {
            option.hidden = String(this.#nextState(option.dataset.libraryBatch)) !== option.dataset.libraryWhen
        }
    }

    /**
     * Shows which of the given items are selected.
     *
     * @param {Iterable} items
     */
    renderItems(items) {
        const { isActive } = this

        for (const item of items) {
            const isSelected = this.#selected.has(item.dataset.libraryItem)

            item.toggleAttribute('data-selected', isSelected)

            if (isActive) {
                item.setAttribute('aria-selected', String(isSelected))
                item.setAttribute('draggable', String(isSelected && this.#drag === null))
            } else {
                item.removeAttribute('aria-selected')
                item.removeAttribute('draggable')
            }
        }
    }

    get #hasEverything() {
        return this.#entries !== null && this.#entries.size > 0 && this.#selected.size >= this.#entries.size
    }

    /**
     * Returns the state an action gives the selected titles.
     *
     * @param {string} state
     * @returns {boolean}
     */
    #nextState(state) {
        return this.#selected.size === 0 || [...this.#selected].some((slug) => !this.#entries?.get(slug)?.[state])
    }

    // MARK: - Actions
    #onClick(event) {
        if (this.#ignoresClick) {
            this.#ignoresClick = false
            event.preventDefault()
            event.stopPropagation()
            return
        }

        if (event.target.closest('[data-library-select]')) {
            this.begin()
            return
        }

        if (!this.isActive) {
            return
        }

        const item = event.target.closest(this.#itemSelector)

        if (item) {
            event.preventDefault()
            event.stopPropagation()
            this.#toggle(item.dataset.libraryItem)
        } else if (event.target.closest('[data-library-cancel]')) {
            this.end()
        } else if (event.target.closest('[data-library-select-all]')) {
            this.#selected = this.#hasEverything ? new Set() : new Set(this.#entries.keys())
            this.render()
        } else {
            this.#perform(event.target)
        }
    }

    #toggle(slug) {
        if (!this.#selected.delete(slug)) {
            this.#selected.add(slug)
        }

        this.render()
    }

    async #perform(target) {
        const move = target.closest('[data-library-move]')
        const batch = target.closest('[data-library-batch]')
        const isDeletion = target.closest('[data-library-delete]') !== null
        const slugs = [...this.#selected]

        if ((!move && !batch && !isDeletion) || slugs.length === 0) {
            return
        }

        if (batch) {
            const state = batch.dataset.libraryBatch
            const isOn = this.#nextState(state)
            const changed = state === 'hidden' ? slugs : slugs.filter((slug) => this.#entries.get(slug)?.[state] !== isOn)

            this.end()
            await this.#library.setState(state, changed, isOn)
            return
        }

        this.end()

        if (move) {
            await this.#library.moveTitles(slugs, Number(move.dataset.libraryMove))
        } else {
            await this.#library.removeTitles(slugs)
        }
    }

    // MARK: - Dragging
    #onPointerDown(event) {
        this.#ignoresClick = false

        const { root } = this.#library
        const isInList = root?.querySelector('[data-library-items]')?.contains(event.target)
        const isOnTitle = event.target.closest?.('a, button, [data-library-rate]') !== null
        const isOnSelection = this.#selected.has(event.target.closest?.(this.#itemSelector)?.dataset.libraryItem)

        const isOnHeader = event.target.closest?.('[data-library-header]') !== null

        if (event.pointerType !== 'mouse' || event.button !== 0 || !isInList || isOnHeader || !this.#library.isOwner || (this.isActive ? isOnSelection : isOnTitle)) {
            return
        }

        event.preventDefault()
        this.#drag = { x: event.pageX, y: event.pageY, base: new Set(this.#selected), band: null }
    }

    #onPointerMove(event) {
        if (!this.#drag) {
            return
        }

        const { x, y } = this.#drag

        if (!this.#drag.band) {
            if (Math.hypot(event.pageX - x, event.pageY - y) < this.#dragThreshold) {
                return
            }

            this.begin()
            this.#drag.band = this.#library.root.querySelector('template[data-library-band]').content.firstElementChild.cloneNode(true)
            document.body.append(this.#drag.band)
        }

        const left = Math.min(x, event.pageX)
        const top = Math.min(y, event.pageY)
        const right = Math.max(x, event.pageX)
        const bottom = Math.max(y, event.pageY)

        Object.assign(this.#drag.band.style, { left: `${left}px`, top: `${top}px`, width: `${right - left}px`, height: `${bottom - top}px` })
        this.#selected = new Set(this.#drag.base)

        for (const item of this.#library.root.querySelectorAll(this.#itemSelector)) {
            const rect = item.getBoundingClientRect()
            const isCovered = rect.left + window.scrollX < right && rect.right + window.scrollX > left
                && rect.top + window.scrollY < bottom && rect.bottom + window.scrollY > top

            if (isCovered) {
                this.#selected.add(item.dataset.libraryItem)
            }
        }

        const covered = this.#library.singleList?.covered({
            left: left - window.scrollX,
            top: top - window.scrollY,
            right: right - window.scrollX,
            bottom: bottom - window.scrollY,
        })

        for (const slug of covered ?? []) {
            this.#selected.add(slug)
        }

        this.render()
    }

    #endDrag() {
        const band = this.#drag?.band

        this.#drag = null

        if (band) {
            band.remove()
            this.render()
            this.#keepPosition(() => this.#library.root?.removeAttribute('data-dragging'))
            this.#ignoresClick = true
            setTimeout(() => {
                this.#ignoresClick = false
            })
        }
    }
}
