// search-overlay.js

import DialogStack from './dialog-stack'

export default class SearchOverlay {
    #overlaySelector = '[data-search-overlay]'
    #contentSelector = '[data-page-content]'
    #resultsSelector = '[data-paginated="search"]'
    #pageFieldSelector = '[data-page-content] [data-paginated="search"] input[name="q"]'
    #searchPath = '/search'
    #suggestionsPath = '/search/suggestions'
    #delay = 300
    #timer = null
    #request = null
    #isClosing = false

    constructor() {
        document.addEventListener('mousedown', (event) => this.#onPress(event), true)
        document.addEventListener('click', (event) => this.#onClick(event), true)
        document.addEventListener('keydown', (event) => this.#onKeydown(event), true)
        document.addEventListener('input', (event) => this.#onInput(event))
        document.addEventListener('submit', (event) => this.#onSubmit(event), true)
        document.addEventListener('livewire:navigating', () => this.#onNavigating())
        window.addEventListener('popstate', (event) => this.#onPopState(event))
    }

    get #overlay() {
        return document.querySelector(this.#overlaySelector)
    }

    #isOpen(overlay) {
        return overlay !== null && !overlay.hidden
    }

    #isPlainClick(event) {
        return event.button === 0 && !event.metaKey && !event.ctrlKey && !event.shiftKey && !event.altKey
    }

    #input(overlay) {
        return overlay.querySelector('[data-search-overlay-input]')
    }

    #view(overlay, name) {
        return overlay.querySelector(`[data-search-view="${name}"]`)
    }

    #action(target) {
        const element = target.closest?.('a[href], button')

        if (!element) {
            return null
        }

        const overlay = this.#overlay

        if (element.hasAttribute('data-search-open')) {
            return overlay || document.querySelector(this.#pageFieldSelector) ? { name: 'open' } : null
        }

        if (!this.#isOpen(overlay) || !overlay.contains(element)) {
            return null
        }

        if (element.hasAttribute('data-search-close')) {
            return { name: 'close' }
        }

        if (!element.matches('a') || element.target === '_blank' || element.getAttribute('href').startsWith('#')) {
            return null
        }

        const url = new URL(element.href, window.location.href)

        return url.origin === window.location.origin && url.pathname === this.#searchPath ? { name: 'load', url: url.href } : null
    }

    #perform({ name, url }) {
        if (name === 'open') {
            this.#open()
        } else if (name === 'close') {
            this.#close()
        } else {
            this.#load(this.#overlay, url)
        }
    }

    #onPress(event) {
        if (this.#isPlainClick(event) && this.#action(event.target) !== null) {
            event.stopPropagation()
        }
    }

    #onClick(event) {
        if (!this.#isPlainClick(event)) {
            return
        }

        const action = this.#action(event.target)

        if (action === null) {
            return
        }

        event.preventDefault()
        event.stopPropagation()
        this.#perform(action)
    }

    #onKeydown(event) {
        const isCommandK = (event.metaKey || event.ctrlKey) && event.key.toLowerCase() === 'k'

        const isShortcut = isCommandK || (event.key === '/' && !this.#isTyping(event.target))

        if (isShortcut && navigator.onLine) {
            event.preventDefault()
            this.#open()
            return
        }

        if (event.key === 'Escape') {
            if (this.#isOpen(this.#overlay) && !this.#isCovered()) {
                event.preventDefault()
                this.#close()
            }

            return
        }

        if (event.key === 'Enter' && !event.altKey && !event.ctrlKey && !event.metaKey && !event.shiftKey) {
            const action = this.#action(event.target)

            if (action !== null) {
                event.preventDefault()
                event.stopPropagation()
                this.#perform(action)
            }
        }
    }

    #isTyping(target) {
        return target.isContentEditable || ['INPUT', 'TEXTAREA', 'SELECT'].includes(target.tagName)
    }

    #isCovered() {
        return DialogStack.isOpen || document.body.classList.contains('overflow-y-hidden') || document.querySelector('[data-settings-overlay]:not([hidden])') !== null
    }

    #onInput(event) {
        if (!event.target.matches('[data-search-overlay-input]')) {
            return
        }

        const overlay = this.#overlay

        clearTimeout(this.#timer)
        this.#cancelRequest(overlay)

        if (event.target.value.trim() === '') {
            this.#showLanding(overlay)
            return
        }

        this.#timer = setTimeout(() => this.#suggest(overlay), this.#delay)
    }

    #onSubmit(event) {
        if (!event.target.matches('[data-search-overlay-form]')) {
            return
        }

        event.preventDefault()

        const overlay = this.#overlay
        const query = this.#input(overlay).value.trim()

        if (query === '') {
            this.#showLanding(overlay)
            return
        }

        const params = new URLSearchParams({ q: query })

        for (const name of ['type', 'scope']) {
            const value = this.#view(overlay, 'results').querySelector(`[data-search-bar] [name="${name}"]`)?.value

            if (value) {
                params.set(name, value)
            }
        }

        this.#load(overlay, `${this.#searchPath}?${params}`)
    }

    #onNavigating() {
        const overlay = this.#overlay

        if (!this.#isOpen(overlay)) {
            return
        }

        // Livewire keeps the page's HTML for Back.
        clearTimeout(this.#timer)
        this.#cancelRequest(overlay)
        this.#input(overlay).setAttribute('value', this.#input(overlay).value)
    }

    #onPopState(event) {
        const state = event.state ?? {}

        if (state.alpine?.snapshotIdx) {
            return
        }

        const overlay = this.#overlay

        if ('searchBase' in state) {
            if (!this.#isOpen(overlay) && !this.#isClosing) {
                window.location.reload()
                return
            }

            const { searchBase, searchTitle, searchScroll } = state

            this.#isClosing = false
            window.history.replaceState({ ...(searchBase ?? {}), searchBase, searchTitle, searchScroll }, '')
            this.#hide(overlay)
            document.title = searchTitle
            window.scrollTo({ top: searchScroll, behavior: 'instant' })
            return
        }

        if (state.search && overlay && window.location.pathname === this.#searchPath) {
            this.#show(overlay)

            if (window.location.search === '') {
                this.#showLanding(overlay)
            } else {
                this.#load(overlay, window.location.href)
            }
        }
    }

    #open() {
        const overlay = this.#overlay

        if (!overlay) {
            document.querySelector(this.#pageFieldSelector)?.focus()
            return
        }

        if (this.#isOpen(overlay)) {
            window.scrollTo({ top: 0, behavior: 'instant' })
            this.#input(overlay).select()
            return
        }

        if (this.#isCovered()) {
            return
        }

        const { searchBase, searchTitle, searchScroll, ...pageState } = window.history.state ?? {}

        window.history.replaceState({
            searchBase: Object.keys(pageState).length > 0 ? pageState : null,
            searchTitle: document.title,
            searchScroll: window.scrollY,
        }, '')
        window.history.pushState({ search: true }, '', this.#searchPath)
        this.#show(overlay)
        this.#input(overlay).focus({ preventScroll: true })
        this.#loadDiscover(overlay)
    }

    #show(overlay) {
        window.dispatchEvent(new CustomEvent('search-opened'))
        document.title = overlay.dataset.searchTitle
        document.querySelector(this.#contentSelector).hidden = true
        overlay.hidden = false
        window.scrollTo({ top: 0, behavior: 'instant' })
    }

    #hide(overlay) {
        clearTimeout(this.#timer)
        this.#cancelRequest(overlay)
        this.#input(overlay).blur()
        this.#input(overlay).value = ''
        this.#view(overlay, 'suggestions').replaceChildren()
        this.#view(overlay, 'results').replaceChildren()
        this.#showView(overlay, 'landing')
        overlay.hidden = true
        document.querySelector(this.#contentSelector).hidden = false
    }

    #close() {
        this.#isClosing = true
        this.#hide(this.#overlay)
        window.history.back()
    }

    #showView(overlay, name) {
        for (const view of overlay.querySelectorAll('[data-search-view]')) {
            view.hidden = view.dataset.searchView !== name
        }
    }

    #showLanding(overlay) {
        this.#cancelRequest(overlay)
        this.#showView(overlay, 'landing')
        this.#view(overlay, 'results').replaceChildren()
        this.#replaceURL(this.#searchPath)
        this.#loadDiscover(overlay)
    }

    #replaceURL(url) {
        window.history.replaceState({ ...(window.history.state ?? {}), search: true }, '', url)
    }

    #cancelRequest(overlay) {
        this.#request?.abort()
        this.#request = null
        this.#setBusy(overlay, false)
    }

    #setBusy(overlay, isBusy) {
        overlay.querySelector('[data-search-overlay-spinner]').hidden = !isBusy
    }

    async #fetch(overlay, url) {
        const request = new AbortController()

        this.#cancelRequest(overlay)
        this.#request = request
        this.#setBusy(overlay, true)

        try {
            const response = await fetch(url, { headers: { Accept: 'text/html' }, signal: request.signal })

            return { response, html: await response.text() }
        } catch (error) {
            if (error.name !== 'AbortError') {
                throw error
            }

            return null
        } finally {
            if (this.#request === request) {
                this.#request = null
                this.#setBusy(overlay, false)
            }
        }
    }

    async #loadDiscover(overlay) {
        const discover = overlay.querySelector('[data-search-discover]')

        if (discover.childElementCount > 0) {
            return
        }

        const response = await fetch(this.#suggestionsPath, { headers: { Accept: 'text/html' } })

        if (response.ok) {
            discover.innerHTML = await response.text()
        }
    }

    async #suggest(overlay) {
        const query = this.#input(overlay).value.trim()
        const result = await this.#fetch(overlay, `${this.#suggestionsPath}?q=${encodeURIComponent(query)}`)

        if (!result?.response.ok) {
            return
        }

        this.#view(overlay, 'suggestions').innerHTML = result.html
        this.#showView(overlay, 'suggestions')
    }

    async #load(overlay, url) {
        clearTimeout(this.#timer)

        const target = new URL(url, window.location.href)
        const result = await this.#fetch(overlay, target.href)

        if (result === null) {
            return
        }

        const page = new DOMParser().parseFromString(result.html, 'text/html')
        const results = page.querySelector(this.#resultsSelector)

        if (!result.response.ok || !results) {
            window.Livewire.navigate(target.href)
            return
        }

        await this.#loadAssets(page)

        if (!this.#isOpen(overlay)) {
            return
        }

        const content = document.importNode(results, true)
        const contents = [content]
        const modals = page.querySelector('[x-data="postModals()"]')

        if (modals) {
            contents.push(document.importNode(modals, true))
        }

        content.dataset.paginatedUrl = target.href
        this.#input(overlay).value = target.searchParams.get('q') ?? ''
        this.#view(overlay, 'results').replaceChildren(...contents)
        this.#showView(overlay, 'results')
        this.#replaceURL(target.href)
        window.scrollTo({ top: 0, behavior: 'instant' })
    }

    async #loadAssets(page) {
        const missing = [...page.querySelectorAll('script[type="module"][src], link[rel="stylesheet"][href]')].filter((element) => {
            const attribute = element.matches('link') ? 'href' : 'src'

            return !document.querySelector(`${element.localName}[${attribute}="${CSS.escape(element.getAttribute(attribute))}"]`)
        })

        await Promise.all(missing.map((element) => new Promise((resolve) => {
            const asset = document.createElement(element.localName)

            for (const { name, value } of element.attributes) {
                asset.setAttribute(name, value)
            }

            asset.addEventListener('load', resolve, { once: true })
            asset.addEventListener('error', resolve, { once: true })
            document.head.appendChild(asset)
        })))
    }
}
