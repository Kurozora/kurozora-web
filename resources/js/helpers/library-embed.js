export default class LibraryEmbed {
    #appearances = ['automatic', 'light', 'dark']
    #postedHeight = null

    constructor() {
        window.addEventListener('message', (event) => this.#onMessage(event))

        if (window.parent !== window) {
            this.#observeHeight()
        }
    }

    #onMessage(event) {
        if (event.source !== window.parent) {
            return
        }

        const appearance = event.data?.appearance

        if (!this.#appearances.includes(appearance)) {
            return
        }

        this.#applyAppearance(appearance)
    }

    #applyAppearance(appearance) {
        for (const style of document.querySelectorAll('[data-library-embed-theme]')) {
            const scheme = style.dataset.libraryEmbedTheme

            if (appearance === 'automatic') {
                style.media = `(prefers-color-scheme: ${scheme})`
            } else {
                style.media = appearance === scheme ? 'all' : 'not all'
            }
        }
    }

    #observeHeight() {
        const observer = new ResizeObserver(() => this.#postHeight())
        const header = document.querySelector('[data-library-embed-header]')
        const list = document.querySelector('[data-library-embed-content]')?.firstElementChild

        for (const element of [header, list]) {
            if (element) {
                observer.observe(element)
            }
        }

        window.addEventListener('load', () => this.#postHeight())
    }

    #postHeight() {
        const header = document.querySelector('[data-library-embed-header]')
        const content = document.querySelector('[data-library-embed-content]')

        if (!content) {
            return
        }

        const contentStyle = window.getComputedStyle(content)
        const height = Math.ceil(
            (header?.offsetHeight ?? 0)
            + (content.firstElementChild?.offsetHeight ?? 0)
            + parseFloat(contentStyle.paddingTop)
            + parseFloat(contentStyle.paddingBottom)
        )

        if (height === this.#postedHeight) {
            return
        }

        this.#postedHeight = height
        window.parent.postMessage({ kurozoraEmbedHeight: height }, '*')
    }
}
