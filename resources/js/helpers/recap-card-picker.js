import BoardCredit from './board-credit'
import CardCanvas from './card-canvas'
import RecapCard from './recap-card'
import ShareCardPicture from './share-card-picture'
import ShareLink from './share-link'

export default class RecapCardPicker {
    /**
     * The heights of the previews in each size.
     *
     * @type {Object}
     */
    static #previewHeights = { story: '24rem', square: '18rem', wide: '11rem' }

    /**
     * The renderer of the summary cards.
     *
     * @type {RecapShare}
     */
    #recapShare

    /**
     * What the cards show keyed by the address they come from.
     *
     * @type {Map<string, Promise<Object[]>>}
     */
    #contents = new Map()

    /**
     * The full-size pictures keyed by name.
     *
     * @type {Map<string, Promise<File>>}
     */
    #files = new Map()

    /**
     * The observer that draws cards as they scroll into view.
     *
     * @type {IntersectionObserver}
     */
    #observer = new IntersectionObserver((entries) => {
        for (const { isIntersecting, target } of entries) {
            if (isIntersecting) {
                this.#observer.unobserve(target)
                this.#drawPreview(target)
            }
        }
    })

    constructor(recapShare) {
        this.#recapShare = recapShare

        window.addEventListener('open-modal', ({ detail }) => {
            if (detail?.id === 'recap-cards') {
                this.#picker.querySelectorAll('[data-board]').forEach((board) => BoardCredit.show(board))
                this.#observeCards()
                this.#update()
            }
        })

        document.addEventListener('click', (event) => {
            if (!event.target.closest('[data-recap-picker]')) {
                return
            }

            const card = event.target.closest('[data-recap-card]')
            const segment = event.target.closest('[data-segment]')
            const action = event.target.closest('[data-recap-picker-action]')

            if (card) {
                const isSelected = card.getAttribute('aria-checked') !== 'true'
                card.setAttribute('aria-checked', String(isSelected))
                card.querySelector('[data-recap-card-checkmark]').hidden = !isSelected
                this.#update()
            } else if (segment) {
                this.#resize(segment)
            } else if (action?.dataset.recapPickerAction === 'post') {
                this.#post()
            } else if (action) {
                ShareLink.perform(action, () => this.#share(action.dataset.recapPickerAction))
            }
        })

        document.addEventListener('keydown', (event) => {
            const board = event.target.closest('[data-recap-picker] [data-board-content]')

            if (board && [' ', 'Enter'].includes(event.key)) {
                event.preventDefault()
                board.click()
            }
        })
    }

    /**
     * Whether the picked cards fit in one post.
     *
     * @returns {boolean}
     */
    get #canPost() {
        const cards = this.#selectedCards
        const boards = cards.filter((card) => card.dataset.boardContent)

        return boards.length === 0
            ? cards.length > 0 && cards.length <= Number(this.#picker.dataset.maxPosted)
            : cards.length === 1
    }

    /**
     * The picker on the page.
     *
     * @returns {HTMLElement}
     */
    get #picker() {
        return document.querySelector('[data-recap-picker]')
    }

    /**
     * The cards that can be picked.
     *
     * @returns {HTMLElement[]}
     */
    get #cards() {
        return [...this.#picker.querySelectorAll('[data-recap-card]')]
    }

    /**
     * The picked cards.
     *
     * @returns {HTMLElement[]}
     */
    get #selectedCards() {
        return this.#cards.filter((card) => card.getAttribute('aria-checked') === 'true')
    }

    /**
     * Updates the count and the actions.
     */
    #update() {
        const selectedCount = this.#selectedCards.length
        const count = this.#picker.querySelector('[data-recap-picker-count]')
        count.textContent = count.dataset.format.replace(':x', selectedCount).replace(':y', this.#cards.length)

        for (const action of this.#picker.querySelectorAll('[data-recap-picker-action]')) {
            action.disabled = action.dataset.recapPickerAction === 'post' ? !this.#canPost : selectedCount === 0
        }

        // Tier lists and grids have a single size.
        const hasSizes = this.#selectedCards.some((card) => !card.dataset.boardContent) || selectedCount === 0

        for (const segment of this.#picker.querySelectorAll('[data-segment]')) {
            segment.disabled = !hasSizes
            segment.style.opacity = hasSizes ? '' : '0.4'
        }
    }

    /**
     * Shows the cards in the size of the given segment.
     *
     * @param {HTMLElement} segment
     */
    #resize(segment) {
        for (const option of segment.parentElement.children) {
            option.setAttribute('aria-checked', String(option === segment))
        }

        const size = segment.dataset.segment
        const { width, height } = RecapCard.sizes[size]
        this.#picker.dataset.size = size
        this.#picker.style.setProperty('--card-height', RecapCardPicker.#previewHeights[size])
        this.#picker.style.setProperty('--card-ratio', `${width} / ${height}`)
        this.#observeCards()
    }

    /**
     * Draws the cards once they're in view.
     */
    #observeCards() {
        for (const card of this.#cards.filter(({ dataset }) => !dataset.boardContent)) {
            this.#observer.unobserve(card)
            this.#observer.observe(card)
        }
    }

    /**
     * Draws the preview of a card.
     *
     * @param {HTMLElement} card
     */
    async #drawPreview(card) {
        const { size } = this.#picker.dataset

        try {
            const file = await this.#file(card)

            if (size !== this.#picker?.dataset.size) {
                return
            }

            const image = card.querySelector('img')
            URL.revokeObjectURL(image.src)
            image.src = URL.createObjectURL(file)
        } catch (error) {
            console.error(error)
            card.remove()
            this.#update()
        }
    }

    /**
     * Returns the full-size picture of a card.
     *
     * @param {HTMLElement} card
     * @returns {Promise<File>}
     */
    #file(card) {
        const { size, fileName } = this.#picker.dataset
        const key = card.dataset.recapCard

        if (card.dataset.boardContent) {
            return new ShareCardPicture(card.querySelector('[data-board]')).file(`${fileName}-${key}.png`)
        }

        const name = `${fileName}-${key}${size === 'story' ? '' : `-${size}`}`

        if (!this.#files.has(name)) {
            const file = 'isSummary' in card.dataset ? this.#drawSummary(key, size) : this.#draw(key, size, name)
            file.catch(() => this.#files.delete(name))
            this.#files.set(name, file)
        }

        return this.#files.get(name)
    }

    /**
     * Returns what the cards show.
     *
     * @returns {Promise<Object[]>}
     */
    #content() {
        const { cardsUrl } = this.#picker.dataset

        if (!this.#contents.has(cardsUrl)) {
            const content = fetch(cardsUrl, { headers: { Accept: 'application/json' } }).then((response) => {
                if (!response.ok) {
                    throw new Error(`The cards could not be loaded (${response.status}).`)
                }

                return response.json()
            })
            content.catch(() => this.#contents.delete(cardsUrl))
            this.#contents.set(cardsUrl, content)
        }

        return this.#contents.get(cardsUrl)
    }

    /**
     * Draws a card.
     *
     * @param {string} key
     * @param {string} size
     * @param {string} name
     * @returns {Promise<File>}
     */
    async #draw(key, size, name) {
        const isRightToLeft = 'rightToLeft' in this.#picker.dataset
        const content = (await this.#content()).find((card) => card.key === key)

        if (!content || !CardCanvas.canRead()) {
            throw new Error(`The card ${key} could not be drawn.`)
        }

        return CardCanvas.file(await new RecapCard(content, size, isRightToLeft).draw(), `${name}.jpg`, 'image/jpeg')
    }

    /**
     * Draws a summary card.
     *
     * @param {string} key
     * @param {string} size
     * @returns {Promise<File>}
     */
    async #drawSummary(key, size) {
        const picture = await this.#recapShare.picture(key, size)

        if (!picture) {
            throw new Error('The browser blocks the canvas.')
        }

        return picture
    }

    /**
     * Continues with the picked cards in the feed's composer.
     */
    #post() {
        const { year, month, postUrl } = this.#picker.dataset
        const cards = this.#selectedCards
        const board = cards[0].dataset.boardContent

        window.dispatchEvent(new CustomEvent('close-modal', { detail: { id: 'recap-cards' } }))

        if (board) {
            sessionStorage.setItem('shared-board', JSON.stringify({ ...JSON.parse(board), isFilled: true }))
        } else {
            sessionStorage.setItem('shared-recap', JSON.stringify({
                year: Number(year),
                month: Number(month),
                cards: cards.map((card) => card.dataset.recapCard),
            }))
        }

        window.Livewire.navigate(postUrl)
    }

    /**
     * Saves the picked cards or opens the share sheet with them.
     *
     * @param {string} action
     */
    async #share(action) {
        const files = []

        for (const card of this.#selectedCards) {
            files.push(await this.#file(card))
        }

        if (action === 'more' && navigator.canShare?.({ files })) {
            await navigator.share({ files })
            return
        }

        for (const file of files) {
            ShareLink.save(file)
            await new Promise((resolve) => setTimeout(resolve, 250))
        }
    }
}
