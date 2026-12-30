import CardCanvas from './card-canvas'
import RecapCard from './recap-card'
import RecapShare from './recap-share'

export default class RecapPost {
    /**
     * The width of a drawn card.
     *
     * @type {number}
     */
    static #cardWidth = 540

    /**
     * The element that shows the cards.
     *
     * @type {HTMLElement}
     */
    #element

    /**
     * The observer that draws cards as they scroll into view.
     *
     * @type {IntersectionObserver}
     */
    #observer

    /**
     * Create a new instance.
     *
     * @param {HTMLElement} element
     */
    constructor(element) {
        this.#element = element
    }

    /**
     * Loads the cards and draws them once they're in view.
     */
    async show() {
        const contents = await this.#contents()

        this.#observer = new IntersectionObserver((entries) => {
            for (const { isIntersecting, target } of entries) {
                if (isIntersecting) {
                    this.#observer.unobserve(target)
                    this.#draw(target, contents.find(({ key }) => key === target.dataset.recapPostCard))
                }
            }
        }, { rootMargin: '200px' })

        for (const card of this.#element.querySelectorAll('[data-recap-post-card]')) {
            this.#observer.observe(card)
        }
    }

    /**
     * Returns what the cards show.
     *
     * @returns {Promise<Object[]>}
     */
    async #contents() {
        const { cards, cardsUrl } = this.#element.dataset

        if (cards) {
            return JSON.parse(cards)
        }

        const response = await fetch(cardsUrl, { headers: { Accept: 'application/json' } })

        if (!response.ok) {
            throw new Error(`The cards could not be loaded (${response.status}).`)
        }

        const content = await response.json()
        this.#element.querySelector('[data-recap-post-summary]').textContent = content.summary

        return content.cards
    }

    /**
     * Draws a card.
     *
     * @param {HTMLElement} card
     * @param {?Object} content
     */
    async #draw(card, content) {
        if (!content || (content.story && !CardCanvas.canRead())) {
            card.remove()
            return
        }

        const isRightToLeft = 'rightToLeft' in this.#element.dataset
        const picture = content.story
            ? await this.#recapShare().draw(content.story, content.brand)
            : await new RecapCard(content, 'story', isRightToLeft).draw()
        const canvas = document.createElement('canvas')
        canvas.width = RecapPost.#cardWidth
        canvas.height = RecapPost.#cardWidth * picture.height / picture.width
        canvas.className = 'absolute inset-0 w-full h-full pointer-events-none'

        const context = canvas.getContext('2d')
        context.imageSmoothingQuality = 'high'
        context.drawImage(picture, 0, 0, canvas.width, canvas.height)

        card.setAttribute('aria-label', content.title)
        card.prepend(canvas)
    }

    /**
     * Returns the renderer of the summary cards.
     *
     * @returns {RecapShare}
     */
    #recapShare() {
        return window.recapShare ??= new RecapShare()
    }
}
