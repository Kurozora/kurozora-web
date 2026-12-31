export default class LibraryStatusStrip {
    #track
    #symbols
    #bubble
    #onSelect

    /**
     * The symbol under the pointer.
     *
     * @type {?HTMLElement}
     */
    #tracked = null

    /**
     * Creates the strip that scrolls to a status.
     *
     * @param {HTMLElement} strip
     * @param {Function} onSelect
     */
    constructor(strip, onSelect) {
        this.#track = strip.querySelector('[data-library-strip-track]')
        this.#symbols = [...strip.querySelectorAll('[data-library-strip-status]')]
        this.#bubble = strip.querySelector('[data-library-strip-bubble]')
        this.#onSelect = onSelect

        this.#track.addEventListener('pointerdown', (event) => this.#begin(event))
        this.#track.addEventListener('pointermove', (event) => this.#move(event))
        this.#track.addEventListener('lostpointercapture', () => this.#end())
        this.#track.addEventListener('keydown', (event) => this.#onKeydown(event))
    }

    /**
     * Dims the statuses without titles.
     *
     * @param {Set} statuses
     */
    render(statuses) {
        for (const symbol of this.#symbols) {
            symbol.toggleAttribute('data-is-empty', !statuses.has(Number(symbol.dataset.libraryStripStatus)))
        }
    }

    // MARK: - Pointer
    #begin(event) {
        if (event.button !== 0) {
            return
        }

        event.preventDefault()
        this.#track.setPointerCapture(event.pointerId)
        this.#show(event)
    }

    #move(event) {
        if (this.#track.hasPointerCapture(event.pointerId)) {
            this.#show(event)
        }
    }

    #end() {
        this.#tracked = null
        this.#track.removeAttribute('data-is-tracking')
    }

    #show({ clientY }) {
        const { top } = this.#track.getBoundingClientRect()
        const index = Math.floor((clientY - top) / this.#symbols[0].offsetHeight)
        const symbol = this.#symbols[Math.max(0, Math.min(this.#symbols.length - 1, index))]

        if (symbol === this.#tracked) {
            return
        }

        this.#tracked = symbol
        this.#bubble.textContent = symbol.dataset.title
        this.#bubble.style.top = `${symbol.offsetTop + symbol.offsetHeight / 2}px`
        this.#track.setAttribute('data-is-tracking', '')

        if (!symbol.hasAttribute('data-is-empty')) {
            this.#select(symbol)
        }
    }

    // MARK: - Keyboard
    #onKeydown(event) {
        const step = { ArrowDown: 1, ArrowRight: 1, ArrowUp: -1, ArrowLeft: -1 }[event.key]

        if (!step) {
            return
        }

        event.preventDefault()

        const current = Number(this.#track.getAttribute('aria-valuenow')) - 1
        const candidates = step > 0 ? this.#symbols.slice(current + 1) : this.#symbols.slice(0, current).reverse()
        const symbol = candidates.find((candidate) => !candidate.hasAttribute('data-is-empty'))

        if (symbol) {
            this.#select(symbol)
        }
    }

    #select(symbol) {
        this.#track.setAttribute('aria-valuenow', this.#symbols.indexOf(symbol) + 1)
        this.#track.setAttribute('aria-valuetext', symbol.dataset.title)
        this.#onSelect(Number(symbol.dataset.libraryStripStatus))
    }
}
