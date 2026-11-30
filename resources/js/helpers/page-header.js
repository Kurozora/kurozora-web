// page-header.js

export default class PageHeader {
    #headerSelector = '[data-page-header]'
    #inlineTitleSelector = '[data-page-header-inline-title]'
    #titleSelector = '[data-page-header-title]'

    constructor() {
        document.addEventListener('scroll', () => this.#update(), { capture: true, passive: true })
        document.addEventListener('livewire:navigated', () => this.#update())
        document.addEventListener('kurozora:settings-pane-loaded', () => this.#update())
    }

    /**
     * Shows each header's inline title once the page's own title has scrolled under the header.
     */
    #update() {
        for (const inlineTitle of document.querySelectorAll(this.#inlineTitleSelector)) {
            const header = inlineTitle.closest(this.#headerSelector)
            const title = header?.parentElement.querySelector(this.#titleSelector)

            if (!title || inlineTitle.offsetParent === null) {
                continue
            }

            inlineTitle.classList.toggle('opacity-0', title.getBoundingClientRect().bottom > header.getBoundingClientRect().bottom)
        }
    }
}
