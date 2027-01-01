// unsaved-changes.js

export default class UnsavedChangesGuard {
    #dialogID = 'unsaved-changes'
    #rootSelector = '[data-unsaved-changes]'
    #editedRoots = new WeakSet()
    #pendingLeave = null
    #isLeaving = false
    #currentPage = null

    constructor() {
        document.addEventListener('input', (event) => this.#markEdited(event), true)
        document.addEventListener('change', (event) => this.#markEdited(event), true)
        document.addEventListener('click', (event) => this.#onClick(event))
        document.addEventListener('livewire:navigate', (event) => this.#onNavigate(event))
        document.addEventListener('livewire:navigated', () => this.#onNavigated())
        window.addEventListener('beforeunload', (event) => this.#onBeforeUnload(event))

        document.addEventListener('livewire:init', () => {
            window.Livewire.hook('morphed', ({ el }) => this.#forgetEdits(el))
            window.Livewire.interceptRequest(({ onRedirect }) => {
                onRedirect(() => this.#isLeaving = true)
            })
        })

        this.#rememberCurrentPage()
    }

    /**
     * Whether a part of the page has changes the person hasn't saved.
     *
     * @returns {boolean}
     */
    get hasUnsavedChanges() {
        return [...document.querySelectorAll(this.#rootSelector)].some((root) => {
            return root.dataset.unsavedChanges === 'true' || this.#editedRoots.has(root)
        })
    }

    /**
     * Notes typing the server hasn't seen yet.
     *
     * @param {Event} event
     */
    #markEdited(event) {
        if (!(event.target instanceof Element) || event.target.closest('[data-unsaved-changes-ignore]')) {
            return
        }

        const root = event.target.closest(this.#rootSelector)

        if (root && !root.hasAttribute('data-unsaved-changes-live')) {
            this.#editedRoots.add(root)
        }
    }

    /**
     * Forgets the typing in a component once the server rendered it again.
     *
     * @param {Element} el
     */
    #forgetEdits(el) {
        if (!(el instanceof Element)) {
            return
        }

        this.#editedRoots.delete(el)
        el.querySelectorAll(this.#rootSelector).forEach((root) => this.#editedRoots.delete(root))
    }

    /**
     * Asks before a link without Livewire navigation leaves the page.
     *
     * @param {MouseEvent} event
     */
    #onClick(event) {
        if (!(event.target instanceof Element)) {
            return
        }

        if (event.target.closest('[data-unsaved-changes-discard]')) {
            this.#discard()
            return
        }

        const link = event.target.closest('a[href]')

        if (!link || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
            return
        }

        if (link.target === '_blank' || link.hasAttribute('download') || [...link.attributes].some((attribute) => attribute.name.startsWith('wire:navigate'))) {
            return
        }

        const destination = new URL(link.href, window.location.href)

        if (destination.pathname === window.location.pathname && destination.search === window.location.search && destination.hash !== '') {
            return
        }

        if (!this.hasUnsavedChanges) {
            return
        }

        event.preventDefault()
        this.#ask(() => window.Livewire.navigate(destination.href))
    }

    /**
     * Asks before Livewire navigates away from the page.
     *
     * @param {CustomEvent} event
     */
    #onNavigate(event) {
        if (this.#isLeaving || !this.hasUnsavedChanges) {
            return
        }

        event.preventDefault()

        const { url, history: isHistory } = event.detail

        if (isHistory && this.#currentPage) {
            window.history.pushState(this.#currentPage.state, '', this.#currentPage.url)
        }

        this.#ask(() => {
            if (isHistory) {
                window.history.back()
            } else {
                window.Livewire.navigate(url.href ?? url)
            }
        })
    }

    /**
     * Starts the next page with no leave pending.
     */
    #onNavigated() {
        this.#isLeaving = false
        this.#pendingLeave = null
        this.#rememberCurrentPage()
    }

    /**
     * Asks the browser to confirm reloading or closing a page with changes.
     *
     * @param {BeforeUnloadEvent} event
     */
    #onBeforeUnload(event) {
        if (this.#isLeaving || !this.hasUnsavedChanges) {
            return
        }

        event.preventDefault()
        event.returnValue = ''
    }

    /**
     * Shows the dialog asking whether to discard the changes.
     *
     * @param {Function} leave - leaves the page once the changes are discarded
     */
    #ask(leave) {
        this.#pendingLeave = leave
        window.dispatchEvent(new CustomEvent('open-modal', { detail: { id: this.#dialogID } }))
    }

    /**
     * Discards the changes and leaves the page.
     */
    #discard() {
        const leave = this.#pendingLeave

        this.#pendingLeave = null

        if (!leave) {
            return
        }

        this.#isLeaving = true
        window.dispatchEvent(new CustomEvent('close-modal', { detail: { id: this.#dialogID } }))
        leave()
    }

    /**
     * Keeps the page's history entry for returning to it.
     */
    #rememberCurrentPage() {
        this.#currentPage = { state: window.history.state, url: window.location.href }
    }
}
