import SegmentPill from './segment-pill'

export default class SegmentedControls {
    #trackSelector = '[data-segments]'
    #segmentSelector = '[role="radio"]'
    #dragDistance = 4
    #edgeWidth = 40
    #edgeSpeed = 8

    /**
     * The pill that is being dragged.
     *
     * @type {?Object}
     */
    #drag = null

    /**
     * Whether the click that ends a drag is ignored.
     *
     * @type {boolean}
     */
    #ignoresClick = false

    /**
     * The segment of the open page while another page loads.
     *
     * @type {?HTMLElement}
     */
    #leftSegment = null

    constructor() {
        document.addEventListener('livewire:navigating', () => this.#restore())
        document.addEventListener('pointerdown', (event) => this.#onPointerDown(event))
        document.addEventListener('pointermove', (event) => this.#onPointerMove(event))
        document.addEventListener('pointerup', (event) => this.#onPointerEnd(event, true))
        document.addEventListener('pointercancel', (event) => this.#onPointerEnd(event, false))
        document.addEventListener('click', (event) => this.#onClick(event), { capture: true })
    }

    // MARK: - Selecting
    #onClick(event) {
        if (event.isTrusted && this.#ignoresClick) {
            this.#ignoresClick = false
            event.preventDefault()
            event.stopImmediatePropagation()
            return
        }

        const track = event.target.closest?.(this.#trackSelector)
        const segment = event.target.closest?.('[data-segment]')
        const selected = track && SegmentPill.selected(track)

        if (!segment || segment === selected) {
            return
        }

        if (track?.hasAttribute('data-segment-links')) {
            this.#leftSegment ??= selected
            window.Livewire.navigate(segment.dataset.segment)
        }

        if (!selected || !event.isTrusted) {
            return
        }

        const start = SegmentPill.bounds(selected)

        requestAnimationFrame(() => this.#select(track, segment, start))
    }

    /**
     * Selects the segment of the open page again before the browser keeps the page for going back.
     */
    #restore() {
        if (this.#leftSegment?.isConnected) {
            SegmentPill.select(this.#segments(this.#leftSegment.closest(this.#trackSelector)), this.#leftSegment)
        }

        this.#leftSegment = null
    }

    #select(track, segment, start) {
        if (segment.isConnected) {
            SegmentPill.select(this.#segments(track), segment)
            SegmentPill.slide(segment, start)
        }
    }

    #segments(track) {
        return [...track.querySelectorAll(this.#segmentSelector)]
    }

    // MARK: - Dragging
    #onPointerDown(event) {
        this.#ignoresClick = false

        const track = event.target.closest?.(this.#trackSelector)
        const segment = event.target.closest?.(this.#segmentSelector)

        if (this.#drag || !track || !event.isPrimary || event.button !== 0 || segment !== SegmentPill.selected(track)) {
            return
        }

        this.#drag = {
            id: event.pointerId,
            track,
            start: event.clientX,
            x: event.clientX,
            grab: event.clientX - this.#center(segment),
            position: null,
            frame: null,
        }
    }

    #onPointerMove(event) {
        const drag = this.#drag

        if (drag?.id !== event.pointerId) {
            return
        }

        drag.x = event.clientX

        if (drag.position === null) {
            if (Math.abs(drag.x - drag.start) < this.#dragDistance) {
                return
            }

            drag.track.setPointerCapture(drag.id)
            drag.frame = requestAnimationFrame(() => this.#scroll())
        }

        this.#render()
    }

    #onPointerEnd(event, isDropped) {
        const drag = this.#drag

        if (drag?.id !== event.pointerId) {
            return
        }

        this.#drag = null

        if (drag.position === null) {
            return
        }

        const { track, position } = drag
        const segments = this.#segments(track)
        const selected = SegmentPill.selected(track)

        cancelAnimationFrame(drag.frame)
        this.#ignoresClick = true
        setTimeout(() => this.#ignoresClick = false)
        this.#mark(segments, null)

        if (!selected) {
            return
        }

        const start = SegmentPill.bounds(selected)
        const target = isDropped ? segments[Math.round(position)] : selected

        if (target !== selected) {
            track.dispatchEvent(new CustomEvent('kurozora:segment-dropped', { bubbles: true, detail: { segment: target } }))
            target.click()
        }

        this.#select(track, target, start)
    }

    /**
     * Shows the pill under the pointer.
     */
    #render() {
        const { track, x, grab } = this.#drag
        const segments = this.#segments(track)
        const selected = SegmentPill.selected(track)

        if (selected) {
            const position = this.#position(segments, x - grab)

            this.#drag.position = position
            SegmentPill.place(segments, selected, position)
            this.#mark(segments, segments[Math.round(position)])
        }
    }

    /**
     * Scrolls the control while the pill is held at one of its edges.
     */
    #scroll() {
        const drag = this.#drag

        if (!drag) {
            return
        }

        const { left, right } = drag.track.getBoundingClientRect()
        const past = Math.max(0, drag.x - right + this.#edgeWidth) - Math.max(0, left + this.#edgeWidth - drag.x)
        const { scrollLeft } = drag.track

        drag.track.scrollLeft += Math.round(Math.max(-1, Math.min(1, past / this.#edgeWidth)) * this.#edgeSpeed)

        if (drag.track.scrollLeft !== scrollLeft) {
            this.#render()
        }

        drag.frame = requestAnimationFrame(() => this.#scroll())
    }

    #mark(segments, target) {
        for (const segment of segments) {
            segment.toggleAttribute('data-is-under-pill', segment === target)
        }
    }

    #center(segment) {
        const { left, width } = segment.getBoundingClientRect()

        return left + width / 2
    }

    /**
     * Returns the place between the segments that a point on the screen is at.
     *
     * @param {HTMLElement[]} segments
     * @param {number} x
     * @returns {number}
     */
    #position(segments, x) {
        const centers = segments.map((segment) => this.#center(segment))
        const direction = Math.sign(centers.at(-1) - centers[0])
        const next = centers.findIndex((center) => (center - x) * direction > 0)

        if (next < 1) {
            return next === 0 ? 0 : centers.length - 1
        }

        return next - 1 + (x - centers[next - 1]) / (centers[next] - centers[next - 1])
    }
}
