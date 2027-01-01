import Motion from '../motion'
import SegmentPill from '../segment-pill'

export default class LibraryStatusBar {
    #library
    #animation = { duration: 200, easing: 'ease' }
    #barsSelector = '[data-library-bottom-bars]'
    #barSelector = '[data-library-status-bar]'
    #trackSelector = '[data-library-status-track]'
    #statusSelector = '[data-library-status]'
    #revealMargin = 80

    /**
     * The status the pill was dropped on while its list slides in.
     *
     * @type {?Object}
     */
    #dropped = null

    constructor(library) {
        this.#library = library

        document.addEventListener('kurozora:segment-dropped', (event) => this.#onDropped(event))
        document.addEventListener('scroll', (event) => this.#onScroll(event), { capture: true, passive: true })
        window.addEventListener('resize', () => this.connect())
        document.fonts.ready.then(() => this.connect())
    }

    get #track() {
        return this.#library.root?.querySelector(this.#trackSelector) ?? null
    }

    /**
     * Shows the open status.
     */
    connect() {
        const track = this.#track
        const { pages } = this.#library

        if (!track || !pages || pages.isMoving) {
            return
        }

        this.#dropped = null

        if (!pages.isSingleList) {
            this.setPosition(pages.lists.indexOf(pages.open))
        }

        this.#renderFades(track)
    }

    /**
     * Shows a place between the statuses.
     *
     * @param {number} position
     */
    setPosition(position) {
        const track = this.#track
        const statuses = [...track.querySelectorAll(this.#statusSelector)]
        const place = Math.min(statuses.length - 1, Math.max(0, position))
        const selected = statuses[Math.round(place)]
        const start = this.#centeredOffset(statuses[Math.floor(place)])
        const end = this.#centeredOffset(statuses[Math.ceil(place)])

        if (this.#dropped && this.#dropped.index === this.#library.pages.target) {
            this.#scrollToDropped(statuses, place)
            return
        }

        this.#dropped = null
        track.scrollTo({ left: start + (end - start) * (place % 1), behavior: 'instant' })
        SegmentPill.select(statuses, selected)
        SegmentPill.place(statuses, selected, place)
    }

    /**
     * Brings the status the pill was dropped on to the middle as its list slides in.
     *
     * @param {HTMLElement[]} statuses
     * @param {number} place
     */
    #scrollToDropped(statuses, place) {
        const { index, start, scrollLeft } = this.#dropped
        const progress = Math.min(1, Math.max(0, (place - start) / (index - start)))
        const end = this.#centeredOffset(statuses[index])

        this.#track.scrollTo({ left: scrollLeft + (end - scrollLeft) * progress, behavior: 'instant' })
    }

    #onDropped({ target, detail }) {
        if (!target.matches(this.#trackSelector)) {
            return
        }

        const { pages } = this.#library
        const statuses = [...target.querySelectorAll(this.#statusSelector)]

        this.#dropped = {
            index: statuses.indexOf(detail.segment),
            start: pages.lists.indexOf(pages.open),
            scrollLeft: target.scrollLeft,
        }
    }

    /**
     * Returns how far the bar scrolls to show a status in the middle.
     *
     * @param {HTMLElement} status
     * @returns {number}
     */
    #centeredOffset(status) {
        const { scrollWidth, clientWidth } = this.#track

        return Math.min(scrollWidth - clientWidth, Math.max(0, status.offsetLeft - (clientWidth - status.offsetWidth) / 2))
    }

    /**
     * Glides from where the bar was to where a change of the page puts it.
     *
     * @param {Function} change
     */
    glide(change) {
        const bars = this.#track.closest(this.#barsSelector)
        const { top } = bars.getBoundingClientRect()

        for (const animation of bars.getAnimations()) {
            animation.cancel()
        }

        change()

        const distance = top - bars.getBoundingClientRect().top

        if (Math.abs(distance) >= 1 && !Motion.isReduced) {
            bars.animate([{ transform: `translateY(${distance}px)` }, { transform: 'none' }], this.#animation)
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
