// settings-overlay.js

export default class SettingsOverlay {
    #overlaySelector = '[data-settings-overlay]'
    #paneSelector = '[data-settings-pane]'
    #listSelector = '[data-settings-list]'
    #sidebarSelector = '[data-settings-sidebar]'
    #contentSelector = '[data-settings-pane-content]'
    #activeLinkClasses = ['bg-tint', 'btn-text-tinted']
    #inactiveLinkClasses = ['text-secondary', 'hover:bg-tint-800', 'hover:btn-text-tinted', 'active:bg-tint', 'active:btn-text-tinted']
    #settingsPath = '/profile/settings'
    #paneLoadedEvent = 'kurozora:settings-pane-loaded'
    #returnURLKey = 'settingsReturnURL'
    #wideLayout = window.matchMedia('(min-width: 1280px)')
    #request = null
    #entries = []
    #rootURL = null
    #baseTitle = null
    #pendingURL = null

    constructor() {
        document.addEventListener('mousedown', (event) => this.#onPress(event), true)
        document.addEventListener('click', (event) => this.#onClick(event), true)
        document.addEventListener('keydown', (event) => this.#onKeydown(event), true)
        document.addEventListener('livewire:navigating', () => this.#onNavigating())
        document.addEventListener('livewire:navigated', () => this.#onNavigated())
        window.addEventListener('popstate', (event) => this.#onPopState(event))
        window.addEventListener('settings-load', (event) => this.#onSettingsLoad(event))
    }

    #onSettingsLoad(event) {
        const overlay = this.#overlay
        const url = event.detail?.url

        if (!overlay || !url || (!this.#isOpen(overlay) && !this.#isStandalone(overlay))) {
            return
        }

        if (!this.#isSettingsPath(new URL(url, window.location.href).pathname)) {
            return
        }

        if (event.detail.back) {
            this.#goBack(overlay, url)
        } else {
            this.#load(overlay, url, { history: 'push' })
        }
    }

    get #overlay() {
        return document.querySelector(this.#overlaySelector)
    }

    get #indexURL() {
        return new URL(this.#settingsPath, window.location.origin).href
    }

    #isStandalone(overlay) {
        return overlay.hasAttribute('data-settings-standalone')
    }

    #isOpen(overlay) {
        return !overlay.classList.contains('hidden')
    }

    #isPlainClick(event) {
        return event.button === 0 && !event.metaKey && !event.ctrlKey && !event.shiftKey && !event.altKey
    }

    #isSettingsPath(pathname) {
        return pathname === this.#settingsPath || pathname.startsWith(`${this.#settingsPath}/`)
    }

    #isIndexURL(url) {
        return new URL(url, window.location.href).pathname === this.#settingsPath
    }

    #isSameURL(first, second) {
        const firstURL = new URL(first, window.location.href)
        const secondURL = new URL(second, window.location.href)

        return firstURL.pathname === secondURL.pathname && firstURL.search === secondURL.search
    }

    #content(overlay) {
        return overlay.querySelector(`${this.#paneSelector} ${this.#contentSelector}`)
    }

    #action(target) {
        const link = target.closest('a[href]')

        if (!link) {
            return null
        }

        if (link.hasAttribute('data-settings-open')) {
            const overlay = this.#overlay
            return overlay && !this.#isStandalone(overlay) ? { name: 'open', link } : null
        }

        const overlay = link.closest(this.#overlaySelector)

        if (!overlay || (!this.#isOpen(overlay) && !this.#isStandalone(overlay))) {
            return null
        }

        if (link.hasAttribute('data-settings-close')) {
            return this.#isStandalone(overlay) ? null : { name: 'close', link }
        }

        if (link.target === '_blank' || link.hasAttribute('download') || link.closest('[data-paginated] nav[aria-label="Pagination Navigation"]')) {
            return null
        }

        const url = new URL(link.href, window.location.href)

        if (url.origin !== window.location.origin) {
            return null
        }

        if (link.hasAttribute('data-settings-back')) {
            return { name: 'back', link }
        }

        if (!this.#isSettingsPath(url.pathname)) {
            return this.#isStandalone(overlay) ? null : { name: 'leave', link }
        }

        return url.pathname === this.#settingsPath ? { name: 'list', link } : { name: 'load', link }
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
        if (event.key === 'Escape') {
            this.#onEscape()
            return
        }

        if (event.key !== 'Enter' || event.altKey || event.ctrlKey || event.metaKey || event.shiftKey) {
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

    #onEscape() {
        const overlay = this.#overlay
        const isModalOpen = document.body.classList.contains('overflow-y-hidden')

        if (overlay && this.#isOpen(overlay) && !this.#isStandalone(overlay) && !isModalOpen) {
            this.#close(overlay)
        }
    }

    #onNavigating() {
        const overlay = this.#overlay

        this.#request?.abort()

        if (!overlay || this.#isStandalone(overlay)) {
            return
        }

        overlay.classList.add('hidden')
        this.#setView(overlay, 'list')
        overlay.querySelector(this.#paneSelector).replaceChildren()
        this.#markActive(overlay, null)
        document.documentElement.classList.remove('overflow-hidden')
    }

    #settingsState(state) {
        const settingsState = state?.settings

        return settingsState && this.#isSameURL(settingsState.url, window.location.href) ? settingsState : null
    }

    #onNavigated() {
        const overlay = this.#overlay
        const settingsState = this.#settingsState(window.history.state)

        this.#pendingURL = null
        this.#baseTitle = null
        this.#entries = []

        if (settingsState) {
            this.#entries[settingsState.depth - 1] = settingsState.url
        }

        if (!this.#isSettingsPath(window.location.pathname)) {
            this.#storage()?.setItem(this.#returnURLKey, window.location.href)
        }

        if (!overlay) {
            this.#rootURL = null
            document.documentElement.classList.remove('overflow-hidden')
            return
        }

        const isStandalone = this.#isStandalone(overlay)

        this.#rootURL = isStandalone ? window.location.href : null

        if (isStandalone) {
            this.#applyReturnURL(overlay)
        }

        if (!isStandalone && settingsState) {
            this.#show(overlay)
            this.#display(overlay, settingsState.url)
            return
        }

        document.documentElement.classList.toggle('overflow-hidden', this.#isOpen(overlay) && !isStandalone)

        if (isStandalone && this.#content(overlay) === null && this.#wideLayout.matches) {
            this.#load(overlay, overlay.dataset.settingsDefaultUrl, { history: null })
        }
    }

    #onPopState(event) {
        const overlay = this.#overlay

        if (!overlay) {
            return
        }

        const state = event.state ?? {}

        if (state.alpine?.snapshotIdx) {
            return
        }

        if ('settingsBase' in state) {
            window.history.replaceState({ ...(state.settingsBase ?? {}), settingsBase: state.settingsBase }, '')
            this.#entries = []
            this.#hide(overlay)

            if (this.#pendingURL) {
                const url = this.#pendingURL
                this.#pendingURL = null
                window.Livewire.navigate(url)
            }

            return
        }

        const settingsState = this.#settingsState(state)

        if (!settingsState) {
            if (this.#isStandalone(overlay) && this.#isSettingsPath(window.location.pathname)) {
                this.#entries = []
                this.#display(overlay, window.location.href)
            }

            return
        }

        this.#entries.length = settingsState.depth
        this.#entries[settingsState.depth - 1] = settingsState.url

        if (!this.#isStandalone(overlay) && !this.#isOpen(overlay)) {
            this.#show(overlay)
        }

        this.#display(overlay, settingsState.url)
    }

    #perform({ name, link }) {
        const overlay = this.#overlay

        switch (name) {
            case 'open':
                this.#open(overlay)
                break
            case 'close':
                this.#close(overlay)
                break
            case 'back':
                this.#goBack(overlay, link.href)
                break
            case 'list':
                this.#showList(overlay, { pushes: true })
                break
            case 'load':
                this.#load(overlay, link.href, { history: 'push' })
                break
            case 'leave':
                this.#leave(overlay, link.href)
                break
        }
    }

    #show(overlay) {
        window.dispatchEvent(new CustomEvent('settings-opened'))
        this.#baseTitle = document.title
        overlay.classList.remove('hidden')
        document.documentElement.classList.add('overflow-hidden')
    }

    #hide(overlay) {
        this.#cancelLoad(overlay)
        overlay.classList.add('hidden')
        document.documentElement.classList.remove('overflow-hidden')

        if (this.#baseTitle !== null) {
            document.title = this.#baseTitle
            this.#baseTitle = null
        }
    }

    #open(overlay) {
        if (this.#isOpen(overlay)) {
            return
        }

        const pageState = { ...(window.history.state ?? {}) }
        delete pageState.settingsBase

        window.history.replaceState({ settingsBase: Object.keys(pageState).length > 0 ? pageState : null }, '')
        this.#entries = []
        this.#show(overlay)
        this.#visibleCloseButton(overlay)?.focus({ preventScroll: true })

        const content = this.#content(overlay)

        if (!this.#wideLayout.matches) {
            this.#showList(overlay, { pushes: true })
            return
        }

        const url = content?.dataset.settingsUrl ?? overlay.dataset.settingsDefaultUrl

        this.#setView(overlay, 'pane')
        this.#pushEntry(url, content?.dataset.settingsTitle ?? overlay.dataset.settingsTitle)

        if (content === null) {
            this.#load(overlay, url, { history: null })
        }
    }

    #close(overlay) {
        const depth = this.#entries.length

        this.#hide(overlay)

        if (depth > 0) {
            window.history.go(-depth)
        }
    }

    #leave(overlay, url) {
        const depth = this.#entries.length

        this.#hide(overlay)

        if (depth > 0) {
            this.#pendingURL = url
            window.history.go(-depth)
        } else {
            window.Livewire.navigate(url)
        }
    }

    #goBack(overlay, url) {
        const previousURL = this.#entries.length >= 2
            ? this.#entries[this.#entries.length - 2]
            : (this.#entries.length === 1 ? this.#rootURL : null)

        if (previousURL && this.#isSameURL(previousURL, url)) {
            window.history.back()
        } else if (this.#isIndexURL(url)) {
            this.#showList(overlay, { pushes: true })
        } else {
            this.#load(overlay, url, { history: 'push' })
        }
    }

    #showList(overlay, { pushes = false } = {}) {
        this.#cancelLoad(overlay)
        this.#setView(overlay, 'list')
        overlay.scrollTop = 0

        if (pushes) {
            this.#pushEntry(this.#indexURL, overlay.dataset.settingsTitle)
        } else {
            document.title = overlay.dataset.settingsTitle
        }
    }

    #cancelLoad(overlay) {
        this.#request?.abort()
        this.#request = null
        this.#setBusy(overlay.querySelector(this.#paneSelector), false)
    }

    #setView(overlay, view) {
        overlay.dataset.view = view
        overlay.querySelector(this.#listSelector).classList.toggle('hidden', view === 'pane')
        overlay.querySelector(this.#paneSelector).classList.toggle('hidden', view === 'list')
    }

    #setBusy(pane, isBusy) {
        if (isBusy) {
            pane.setAttribute('aria-busy', 'true')
        } else {
            pane.removeAttribute('aria-busy')
        }

        pane.classList.toggle('opacity-50', isBusy)
        pane.classList.toggle('delay-100', isBusy)
    }

    #storage() {
        try {
            return window.sessionStorage
        } catch {
            return null
        }
    }

    #applyReturnURL(overlay) {
        const returnURL = this.#storage()?.getItem(this.#returnURLKey)

        if (!returnURL || new URL(returnURL, window.location.href).origin !== window.location.origin) {
            return
        }

        for (const button of overlay.querySelectorAll('[data-settings-close]')) {
            button.href = returnURL
        }
    }

    #visibleCloseButton(overlay) {
        return [...overlay.querySelectorAll('[data-settings-close]')].find((button) => button.getClientRects().length > 0)
    }

    #display(overlay, url) {
        this.#cancelLoad(overlay)

        if (this.#isIndexURL(url)) {
            this.#showList(overlay)
            return
        }

        const content = this.#content(overlay)

        if (content && this.#isSameURL(content.dataset.settingsUrl, url)) {
            this.#setView(overlay, 'pane')
            this.#markActive(overlay, content.dataset.settingsActive)
            document.title = content.dataset.settingsTitle
            return
        }

        this.#load(overlay, url, { history: null })
    }

    #pushEntry(url, title) {
        this.#entries.push(url)
        window.history.pushState({ settings: { url, depth: this.#entries.length } }, '', url)

        if (title) {
            document.title = title
        }
    }

    #markActive(overlay, key) {
        for (const row of overlay.querySelectorAll('[data-settings-row]')) {
            const isActive = row.dataset.settingsRow === key

            if (isActive) {
                row.setAttribute('aria-current', 'page')
            } else {
                row.removeAttribute('aria-current')
            }

            if (row.closest(this.#sidebarSelector)) {
                row.classList.remove(...(isActive ? this.#inactiveLinkClasses : this.#activeLinkClasses))
                row.classList.add(...(isActive ? this.#activeLinkClasses : this.#inactiveLinkClasses))
            }
        }
    }

    #loadScripts(scripts) {
        for (const element of scripts.querySelectorAll('script[src]')) {
            const source = element.getAttribute('src')

            if (!document.querySelector(`script[src="${CSS.escape(source)}"]`)) {
                const script = document.createElement('script')
                script.type = 'module'
                script.src = source
                document.head.appendChild(script)
            }
        }
    }

    async #load(overlay, url, { history = null } = {}) {
        const pane = overlay.querySelector(this.#paneSelector)
        const request = new AbortController()
        const row = [...overlay.querySelectorAll('[data-settings-row]')].find((row) => this.#isSameURL(row.href, url))

        this.#request?.abort()
        this.#request = request

        if (row) {
            this.#markActive(overlay, row.dataset.settingsRow)
        }

        this.#setView(overlay, 'pane')
        this.#setBusy(pane, true)

        try {
            const response = await fetch(url, { headers: { Accept: 'text/html', 'X-Settings-Pane': 'true' }, signal: request.signal })
            const page = new DOMParser().parseFromString(await response.text(), 'text/html')
            const content = page.querySelector(this.#contentSelector)

            if (!response.ok || !content) {
                window.Livewire.navigate(url)
                return
            }

            const scripts = document.createElement('div')
            scripts.append(...content.querySelectorAll('script[src], link[rel="modulepreload"]'))

            pane.replaceChildren(document.importNode(content, true))
            this.#loadScripts(scripts)
            this.#markActive(overlay, content.dataset.settingsActive)

            for (const container of pane.querySelectorAll('[data-paginated]')) {
                container.dataset.paginatedUrl ??= url
            }

            overlay.scrollTop = 0

            if (history === 'push') {
                this.#pushEntry(url, content.dataset.settingsTitle)
            } else {
                document.title = content.dataset.settingsTitle
            }

            document.dispatchEvent(new CustomEvent(this.#paneLoadedEvent))
        } catch (error) {
            if (error.name !== 'AbortError') {
                throw error
            }
        } finally {
            if (this.#request === request) {
                this.#request = null
                this.#setBusy(pane, false)
            }
        }
    }
}
