import Motion from '../motion'

export default class LibraryStatusBar {
    #library
    #barSelector = '[data-library-status-bar]'
    #trackSelector = '[data-library-status-track]'
    #statusSelector = '[data-library-status]'
    #selectedSelector = '[data-library-status][aria-checked="true"]'
    #indicatorSelector = '[data-library-status-indicator]'
    #slide = { duration: 300, easing: 'ease' }
    #revealMargin = 80

    constructor(library) {
        this.#library = library

        document.addEventListener('click', (event) => this.#onClick(event))
        document.addEventListener('scroll', (event) => this.#onScroll(event), { capture: true, passive: true })
        window.addEventListener('resize', () => this.connect())
        window.addEventListener('kurozora:page-failed', () => this.#restore())
        document.fonts.ready.then(() => this.connect())
    }

    get #track() {
        return this.#library.root?.querySelector(this.#trackSelector) ?? null
    }

    /**
     * Shows the selected status in a bar that was just drawn.
     */
    connect() {
        const track = this.#track

        if (!track) {
            return
        }

        const selected = track.querySelector(this.#selectedSelector)

        if (selected) {
            this.#center(selected, 'instant')
        }

        this.#renderFades(track)
    }

    // MARK: - Selecting
    #onClick(event) {
        const status = event.target.closest?.(this.#statusSelector)

        if (status?.matches('[data-search-choice]')) {
            this.#select(status)
        }
    }

    /**
     * Slides the pill to a status.
     *
     * @param {HTMLElement} status
     */
    #select(status) {
        const previous = this.#track.querySelector(this.#selectedSelector)

        if (previous === status) {
            return
        }

        const start = previous.querySelector(this.#indicatorSelector).getBoundingClientRect()

        previous.setAttribute('aria-checked', 'false')
        status.setAttribute('aria-checked', 'true')

        if (!Motion.isReduced) {
            const indicator = status.querySelector(this.#indicatorSelector)
            const end = indicator.getBoundingClientRect()

            indicator.animate([
                { left: `${start.left - end.left}px`, right: `${end.right - start.right}px` },
                { left: '0px', right: '0px' },
            ], this.#slide)
        }

        this.#center(status, Motion.scrollBehavior)
    }

    /**
     * Goes back to the status of the list when another one didn't load.
     */
    #restore() {
        const status = this.#track?.querySelector(`[data-library-status="${this.#library.status}"][data-search-choice]`)

        if (status) {
            status.form.elements.status.value = status.value
            this.#select(status)
        }
    }

    // MARK: - Dragging
    /**
     * Shows the statuses while titles are dragged to one of them.
     *
     * @param {boolean} isMoving
     */
    setMoving(isMoving) {
        this.#library.root?.toggleAttribute('data-moving-titles', isMoving)
    }

    /**
     * Scrolls to the status under the dragged titles and the ones beside it.
     *
     * @param {HTMLElement} target
     */
    reveal(target) {
        if (!target.closest(this.#barSelector)) {
            return
        }

        const track = this.#track
        const left = target.offsetLeft - this.#revealMargin
        const right = target.offsetLeft + target.offsetWidth + this.#revealMargin

        if (left < track.scrollLeft) {
            track.scrollTo({ left, behavior: Motion.scrollBehavior })
        } else if (right > track.scrollLeft + track.clientWidth) {
            track.scrollTo({ left: right - track.clientWidth, behavior: Motion.scrollBehavior })
        }
    }

    // MARK: - Scrolling
    #center(status, behavior) {
        const track = this.#track

        track.scrollTo({ left: status.offsetLeft - (track.clientWidth - status.offsetWidth) / 2, behavior })
    }

    #onScroll({ target }) {
        if (target instanceof HTMLElement && target.matches(this.#trackSelector)) {
            this.#renderFades(target)
        }
    }

    /**
     * Fades the edges that hide more statuses.
     *
     * @param {HTMLElement} track
     */
    #renderFades(track) {
        const overflow = track.scrollWidth - track.clientWidth
        const fade = (distance) => overflow > 0 ? Math.min(1, Math.max(0, distance / (overflow / 2))) : 0

        track.style.setProperty('--library-status-left-fade', fade(track.scrollLeft))
        track.style.setProperty('--library-status-right-fade', fade(overflow - track.scrollLeft))
    }
}
