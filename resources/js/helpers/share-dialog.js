import BoardCredit from './board-credit'
import LibraryCardEditor from './library-card-editor'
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

    /**
     * The editor of the library card.
     *
     * @type {LibraryCardEditor}
     */
    #editor = new LibraryCardEditor((library) => {
        this.#change = this.#showLibrary(library)
    })

    /**
     * The latest change of the library card.
     *
     * @type {Promise<void>}
     */
    #change = Promise.resolve()

    /**
     * The number of the latest change of the library card.
     *
     * @type {number}
     */
    #changeCount = 0

    /**
     * The markup of the card before it's customized.
     *
     * @type {string}
     */
    #savedMarkup = ''

    constructor() {
        window.addEventListener('share', ({ detail }) => this.#open(detail))

        document.addEventListener('click', (event) => {
            const button = event.target.closest('[data-share-item]')

            if (button) {
                this.#open({ item: button.dataset.shareItem })
                return
            }

            if (event.target.closest('[data-share-back]')) {
                this.#goBack()
                return
            }

            if (event.target.closest('[data-share-done]')) {
                this.#finishStep()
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
            } else if (event.target.closest('[data-share-customize]')) {
                this.#customize()
            } else if (event.target.closest('[data-library-action="choose"]')) {
                this.#editor.startChoosing()
                this.#show('choose')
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
        this.#changeCount++
        stage.style.removeProperty('--stage-height')

        const markup = page.item ? await this.#loadCard(page) : ''

        if (this.#page !== page) {
            return
        }

        stage.innerHTML = markup
        this.#show('share')

        if (page.board) {
            stage.append(ShareDialog.#copyOf(page.board))
        }

        const looks = this.#looks

        if (!looks && !page.url) {
            return
        }

        this.#adoptCard()
        dialog.toggleAttribute('data-is-library', looks?.dataset.cardLibrary !== undefined)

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
            stage.style.setProperty('--stage-height', looks ? `${looks.offsetHeight}px` : '0px')
            this.#update()
        })
    }

    /**
     * Takes the name and address of the page from its card.
     */
    #adoptCard() {
        const looks = this.#looks

        if (looks) {
            const { title, url, image, cardLibrary: library } = looks.dataset
            this.#page = { ...this.#page, title, url, image, library }
        }

        this.#updateLinks()
    }

    // MARK: - Customizing

    /**
     * Shows a step of the dialog.
     *
     * @param {string} step
     */
    #show(step) {
        const dialog = this.#dialog
        dialog.dataset.step = step

        for (const element of dialog.closest('#share').querySelectorAll('[data-share-step]')) {
            element.hidden = element.dataset.shareStep !== step
        }

        const customizeRow = dialog.querySelector('[data-share-customize]')

        if (customizeRow) {
            customizeRow.hidden = step !== 'share' || !dialog.querySelector('[data-library-controls]')
        }

        dialog.closest('[data-dialog-panel]').scrollTop = 0
    }

    /**
     * Starts customizing the library card.
     */
    #customize() {
        this.#savedMarkup = this.#dialog.querySelector('[data-share-stage]').innerHTML
        this.#editor.show(this.#dialog.querySelector('[data-library-controls]'))
        this.#show('customize')
    }

    /**
     * Leaves a step without its changes.
     */
    #goBack() {
        if (this.#dialog.dataset.step === 'choose') {
            this.#show('customize')
            return
        }

        this.#changeCount++
        this.#dialog.querySelector('[data-share-stage]').innerHTML = this.#savedMarkup
        this.#adoptCard()
        this.#update()
        this.#show('share')
    }

    /**
     * Leaves a step with its changes.
     */
    async #finishStep() {
        if (this.#dialog.dataset.step === 'choose') {
            this.#editor.finishChoosing()
            this.#show('customize')
            return
        }

        await this.#change
        this.#show('share')
        await this.#editor.save()
    }

    /**
     * Shows the library card with new choices.
     *
     * @param {string} library
     */
    async #showLibrary(library) {
        const change = ++this.#changeCount
        const markup = await this.#loadCard({ ...this.#page, library })

        if (markup === '' || change !== this.#changeCount || this.#editor.isDragging) {
            return
        }

        this.#dialog.querySelector('[data-share-stage]').innerHTML = markup
        this.#adoptCard()
        this.#update()
        this.#editor.show(this.#dialog.querySelector('[data-library-controls]'))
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
    async #loadCard({ item, lines = [], library }) {
        const query = new URLSearchParams({ item })

        if (library !== undefined) {
            query.set('library', library)
        }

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
        const { item, lines = [], library } = this.#page
        const { postUrl, canPost } = this.#dialog.dataset

        window.dispatchEvent(new CustomEvent('close-modal', { detail: { id: 'share' } }))

        if (canPost !== undefined) {
            sessionStorage.setItem('shared-card', JSON.stringify({ item, lines, library, style, showsStatus: status, showsRating: rating }))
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
