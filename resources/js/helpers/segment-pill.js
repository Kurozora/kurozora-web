import Motion from './motion'

export default class SegmentPill {
    static #selector = '[data-segment-pill]'
    static #slide = { duration: 250, easing: 'ease' }

    /**
     * Returns the selected segment of a control.
     *
     * @param {HTMLElement} track
     * @returns {?HTMLElement}
     */
    static selected(track) {
        return track.querySelector('[role="radio"][aria-checked="true"]')
    }

    /**
     * Returns where the pill of a segment is on the screen.
     *
     * @param {HTMLElement} segment
     * @returns {DOMRect}
     */
    static bounds(segment) {
        return segment.querySelector(this.#selector).getBoundingClientRect()
    }

    /**
     * Shows the pill at a place between the segments.
     *
     * @param {HTMLElement[]} segments
     * @param {HTMLElement} selected
     * @param {number} position
     */
    static place(segments, selected, position) {
        const start = segments[Math.floor(position)]
        const end = segments[Math.ceil(position)]
        const between = (first, second) => first + (second - first) * (position % 1)
        const left = between(start.offsetLeft, end.offsetLeft)
        const right = between(start.offsetLeft + start.offsetWidth, end.offsetLeft + end.offsetWidth)
        const { style } = selected.querySelector(this.#selector)

        style.left = `${left - selected.offsetLeft}px`
        style.right = `${selected.offsetLeft + selected.offsetWidth - right}px`
    }

    /**
     * Selects a segment and puts every pill back behind its own title.
     *
     * @param {HTMLElement[]} segments
     * @param {HTMLElement} selected
     */
    static select(segments, selected) {
        for (const segment of segments) {
            const { style } = segment.querySelector(this.#selector)

            segment.setAttribute('aria-checked', String(segment === selected))
            style.removeProperty('left')
            style.removeProperty('right')
        }
    }

    /**
     * Slides the pill of a segment to its title from where it was before.
     *
     * @param {HTMLElement} segment
     * @param {DOMRect} start
     */
    static slide(segment, start) {
        if (Motion.isReduced) {
            return
        }

        const end = this.bounds(segment)

        segment.querySelector(this.#selector).animate([
            { left: `${start.left - end.left}px`, right: `${end.right - start.right}px` },
            { left: '0px', right: '0px' },
        ], this.#slide)
    }
}
