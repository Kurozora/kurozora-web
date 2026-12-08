export default class CompareTable {
    /**
     * The element that scrolls the table sideways.
     *
     * @type {?HTMLElement}
     */
    #scroller = null

    /**
     * The copy of the table's header that stays pinned to the top of the window.
     *
     * @type {?HTMLElement}
     */
    #pinnedHead = null

    /**
     * Removes the listeners of the current page.
     *
     * @type {?AbortController}
     */
    #abortController = null

    /**
     * Keeps the pinned header as wide as the table.
     *
     * @type {?ResizeObserver}
     */
    #resizeObserver = null

    /**
     * The pending frame that updates the pinned header.
     *
     * @type {?number}
     */
    #frameRequest = null

    /**
     * Mounts the compare table after every navigation.
     */
    constructor() {
        document.addEventListener('livewire:navigated', () => this.#mount())
    }

    /**
     * Wires up the pinned header, or stays inert when the table is absent.
     */
    #mount() {
        this.#unmount()

        const scroller = document.querySelector('[data-compare-scroller]')
        const pinnedHead = document.querySelector('[data-compare-pinned-head]')

        if (!scroller || !pinnedHead) {
            return
        }

        this.#scroller = scroller
        this.#pinnedHead = pinnedHead
        this.#abortController = new AbortController()

        const options = { passive: true, signal: this.#abortController.signal }
        window.addEventListener('scroll', () => this.#requestUpdate(), options)
        scroller.addEventListener('scroll', () => this.#syncScroll(scroller, pinnedHead), options)
        pinnedHead.addEventListener('scroll', () => this.#syncScroll(pinnedHead, scroller), options)

        this.#resizeObserver = new ResizeObserver(() => this.#requestUpdate())
        this.#resizeObserver.observe(scroller.querySelector('table'))
        this.#update()
    }

    /**
     * Removes the listeners and observer of the previous page.
     */
    #unmount() {
        this.#abortController?.abort()
        this.#resizeObserver?.disconnect()

        if (this.#frameRequest !== null) {
            cancelAnimationFrame(this.#frameRequest)
        }

        this.#abortController = null
        this.#resizeObserver = null
        this.#frameRequest = null
        this.#scroller = null
        this.#pinnedHead = null
    }

    /**
     * Updates the pinned header on the next frame.
     */
    #requestUpdate() {
        if (this.#frameRequest !== null) {
            return
        }

        this.#frameRequest = requestAnimationFrame(() => {
            this.#frameRequest = null
            this.#update()
        })
    }

    /**
     * Shows the pinned header while the table's own header is above the window.
     */
    #update() {
        const table = this.#scroller.querySelector('table')
        const tableBottom = this.#scroller.getBoundingClientRect().bottom
        const isPinned = table.tHead.getBoundingClientRect().top < 0 && tableBottom > 0

        this.#pinnedHead.querySelector('table').style.width = `${table.offsetWidth}px`
        this.#pinnedHead.hidden = !isPinned

        if (isPinned) {
            this.#pinnedHead.style.transform = `translateY(${Math.min(0, tableBottom - this.#pinnedHead.offsetHeight)}px)`
            this.#syncScroll(this.#scroller, this.#pinnedHead)
        }
    }

    /**
     * Scrolls the target sideways to where the source is.
     *
     * @param {HTMLElement} source
     * @param {HTMLElement} target
     */
    #syncScroll(source, target) {
        if (target.scrollLeft !== source.scrollLeft) {
            target.scrollLeft = source.scrollLeft
        }
    }
}
