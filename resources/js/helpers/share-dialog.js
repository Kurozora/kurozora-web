import BoardCredit from './board-credit'
import ShareLink from './share-link'

export default class ShareDialog {
    /**
     * The key of the remembered options.
     *
     * @type {string}
     */
    static storageKey = 'share-card'

    /**
     * The page being shared.
     *
     * @type {Object}
     */
    #page = {}

    constructor() {
        window.addEventListener('share', ({ detail }) => this.#open(detail))

        document.addEventListener('click', (event) => {
            const button = event.target.closest('[data-share-item]')

            if (button) {
                this.#open({ item: button.dataset.shareItem })
                return
            }

            if (!event.target.closest('[data-share-dialog]')) {
                return
            }

            const segment = event.target.closest('[data-segment]')
            const action = event.target.closest('[data-share-action]')

            if (segment) {
                this.#remember({ style: Number(segment.dataset.segment) })
                this.#update()
            } else if (action?.dataset.shareAction === 'post') {
                this.#post()
            } else if (action) {
                ShareLink.perform(action, () => this.#perform(action.dataset.shareAction))
            }
        })

        document.addEventListener('change', ({ target }) => {
            if (target.closest('[data-share-dialog]') && target.dataset.shareSwitch) {
                this.#remember({ [target.dataset.shareSwitch]: target.checked })
                this.#update()
            }
        })
    }

    /**
     * The dialog on the page.
     *
     * @returns {HTMLElement}
     */
    get #dialog() {
        return document.querySelector('[data-share-dialog]')
    }

    /**
     * The looks of the card.
     *
     * @returns {HTMLElement|null}
     */
    get #looks() {
        return this.#dialog.querySelector('[data-share-looks]')
    }

    /**
     * The board, or the card in its current look.
     *
     * @returns {HTMLElement}
     */
    get #card() {
        return this.#dialog.querySelector(`[data-board], [data-share-look="${this.#options.style}"] [data-share-card]`)
    }

    /**
     * The remembered options.
     *
     * @returns {Object}
     */
    get #options() {
        try {
            return { style: 0, status: true, rating: true, ...JSON.parse(localStorage.getItem(ShareDialog.storageKey)) }
        } catch {
            return { style: 0, status: true, rating: true }
        }
    }

    /**
     * Remembers the given options.
     *
     * @param {Object} options
     */
    #remember(options) {
        try {
            localStorage.setItem(ShareDialog.storageKey, JSON.stringify({ ...this.#options, ...options }))
        } catch (error) {
            console.error(error)
        }
    }

    /**
     * Opens the dialog for a page.
     *
     * @param {Object} page
     */
    async #open(page) {
        const dialog = this.#dialog
        const stage = dialog.querySelector('[data-share-stage]')
        this.#page = page
        stage.style.minHeight = ''
        stage.innerHTML = page.item ? await this.#loadCard(page) : ''

        if (this.#page !== page) {
            return
        }

        if (page.board) {
            stage.append(ShareDialog.#copyOf(page.board))
        }

        const looks = this.#looks

        if (looks) {
            const { title, url, image } = looks.dataset
            this.#page = { ...page, title, url, image }
        } else if (!page.url) {
            return
        }

        this.#updateLinks()

        for (const element of dialog.querySelectorAll('[data-share-card-only]')) {
            element.hidden = !looks
        }

        for (const element of dialog.querySelectorAll('[data-share-picture-only]')) {
            element.hidden = !looks && !page.board
        }

        const options = this.#options
        dialog.querySelector('[data-share-options]').hidden = !looks?.matches('[data-status], [data-rating]')

        for (const name of ['status', 'rating']) {
            dialog.querySelector(`[data-share-option="${name}"]`).hidden = !looks?.hasAttribute(`data-${name}`)
            dialog.querySelector(`[data-share-switch="${name}"]`).checked = options[name]
        }

        dialog.querySelector('[data-share-action="more"]').hidden = !navigator.share
        window.dispatchEvent(new CustomEvent('open-modal', { detail: { id: 'share' } }))

        requestAnimationFrame(() => {
            // The options never move while the card changes.
            delete dialog.dataset.hidesStatus
            delete dialog.dataset.hidesRating
            stage.style.minHeight = looks ? `${looks.offsetHeight}px` : ''
            this.#update()
        })
    }

    /**
     * Returns a copy of a board that names its author and the website.
     *
     * @param {HTMLElement} board
     * @returns {HTMLElement}
     */
    static #copyOf(board) {
        const copy = board.cloneNode(true)
        BoardCredit.show(copy, getComputedStyle(board).backgroundColor)
        copy.inert = true

        return copy
    }

    /**
     * Returns the markup of a page's card.
     *
     * @param {Object} page
     * @returns {Promise<string>}
     */
    async #loadCard({ item, lines = [] }) {
        const query = new URLSearchParams({ item })

        if (lines.length > 0) {
            query.set('lines', lines.join('.'))
        }

        try {
            const response = await fetch(`${this.#dialog.dataset.cardUrl}?${query}`, { headers: { Accept: 'text/html' } })
            return response.ok ? await response.text() : ''
        } catch (error) {
            console.error(error)
            return ''
        }
    }

    /**
     * Points the links of every service to the shared page.
     */
    #updateLinks() {
        const { url, title = '', image = '' } = this.#page
        const values = { url, title, image }

        for (const link of this.#dialog.querySelectorAll('[data-share-link]')) {
            link.href = link.dataset.shareLink.replace(/\{(\w+)\}/g, (_, name) => encodeURIComponent(values[name]))
        }
    }

    /**
     * Shows the card with the current options.
     */
    #update() {
        const { style, status, rating } = this.#options
        const dialog = this.#dialog

        dialog.toggleAttribute('data-hides-status', !status)
        dialog.toggleAttribute('data-hides-rating', !rating)
        dialog.querySelector('[data-share-embed-code]').classList.add('invisible')

        for (const segment of dialog.querySelectorAll('[data-segment]')) {
            segment.setAttribute('aria-checked', String(Number(segment.dataset.segment) === style))
        }

        for (const look of dialog.querySelectorAll('[data-share-look]')) {
            look.classList.toggle('invisible', Number(look.dataset.shareLook) !== style)
        }
    }

    /**
     * Continues with the card in the composer of the feed.
     */
    #post() {
        const { style, status, rating } = this.#options
        const { item, lines = [] } = this.#page
        const { postUrl, canPost } = this.#dialog.dataset

        window.dispatchEvent(new CustomEvent('close-modal', { detail: { id: 'share' } }))

        if (canPost !== undefined) {
            sessionStorage.setItem('shared-card', JSON.stringify({ item, lines, style, showsStatus: status, showsRating: rating }))
        }

        // The feed's composer takes the card when it's already on the page.
        if (window.dispatchEvent(new CustomEvent('card-shared', { cancelable: true }))) {
            window.Livewire.navigate(postUrl)
        }
    }

    /**
     * Performs an action.
     *
     * @param {string} action
     */
    async #perform(action) {
        const { title, url } = this.#page

        switch (action) {
            case 'copy-link':
                return navigator.clipboard.writeText(url)
            case 'save':
                return ShareLink.save(await this.#picture())
            case 'embed':
                return this.#showEmbedCode()
            case 'more':
                return navigator.share({ title, url })
        }
    }

    /**
     * Returns the picture of the card.
     *
     * @returns {Promise<File>}
     */
    async #picture() {
        const { default: ShareCardPicture } = await import('./share-card-picture')
        const name = this.#page.title.replace(/[\\/:*?"<>|]+/g, ' ').trim()

        return new ShareCardPicture(this.#card).file(`${name || 'Kurozora'}.png`)
    }

    /**
     * Shows and selects the code of the embed.
     */
    #showEmbedCode() {
        const options = this.#options
        const { embedUrl, ...entry } = this.#looks.dataset
        const url = new URL(embedUrl)
        url.searchParams.set('style', options.style)

        for (const name of ['status', 'rating']) {
            if (options[name] && entry[name] !== undefined) {
                url.searchParams.set(name, entry[name])
            }
        }

        const frame = document.createElement('iframe')
        frame.src = url.href
        frame.width = '300'
        frame.height = String(Math.ceil(this.#card.offsetHeight))
        frame.title = this.#page.title
        frame.style.cssText = 'border: 0; border-radius: 22px; max-width: 100%;'
        frame.allow = 'autoplay; encrypted-media'
        frame.loading = 'lazy'

        const code = this.#dialog.querySelector('[data-share-embed-code]')
        code.value = frame.outerHTML
        code.classList.remove('invisible')
        code.select()
    }
}
