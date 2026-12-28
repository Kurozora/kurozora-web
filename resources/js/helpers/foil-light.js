export default class FoilLight {
    /**
     * The card the pointer is on.
     *
     * @type {HTMLElement|null}
     */
    #card = null

    constructor() {
        document.addEventListener('pointermove', (event) => {
            const card = event.target.closest?.('[data-share-card="foil"]') ?? null

            if (this.#card && this.#card !== card) {
                this.#card.style.transform = ''
            }

            this.#card = card

            if (card) {
                this.#move(card, event)
            }
        }, { passive: true })
    }

    /**
     * Moves the light of a card to the pointer.
     *
     * @param {HTMLElement} card
     * @param {PointerEvent} event
     */
    #move(card, { clientX, clientY }) {
        const { left, top, width, height } = (card.parentElement ?? card).getBoundingClientRect()
        const x = Math.min(Math.max((clientX - left) / width, 0), 1)
        const y = Math.min(Math.max((clientY - top) / height, 0), 1)
        card.style.setProperty('--light-x', x)
        card.style.setProperty('--light-y', y)

        if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            card.style.transform = `perspective(700px) rotateY(${(x - 0.5) * 16}deg) rotateX(${(0.5 - y) * 16}deg)`
        }
    }
}
