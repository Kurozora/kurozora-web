// back-navigation.js

export default class BackNavigation {
    #storageKey = 'navigationStack'
    #maxEntries = 30
    #linkSelector = '[data-back-link]'
    #labelSelector = '[data-back-link-label]'
    #titleSelector = '[data-page-header]:not([hidden] *) h1'
    #titleSuffix = ' — '

    constructor() {
        document.addEventListener('livewire:navigated', () => this.#onNavigated())
    }

    /**
     * Records the page in this tab's stack and points back links at the page before it.
     */
    #onNavigated() {
        const stack = this.#record(this.#read(), {
            url: window.location.pathname + window.location.search,
            title: this.#currentTitle(),
        })

        this.#write(stack)
        this.#updateLinks(stack[stack.length - 2] ?? null)
    }

    /**
     * Returns the stack with the page added, or with the page it returned from removed.
     *
     * @param {Array<{url: string, title: string}>} stack
     * @param {{url: string, title: string}} entry
     *
     * @returns {Array<{url: string, title: string}>}
     */
    #record(stack, entry) {
        if (stack[stack.length - 2]?.url === entry.url) {
            stack.pop()
            stack[stack.length - 1] = entry
        } else if (stack[stack.length - 1]?.url === entry.url) {
            stack[stack.length - 1] = entry
        } else {
            stack.push(entry)
        }

        return stack.slice(-this.#maxEntries)
    }

    /**
     * Points every back link at the previous page.
     *
     * @param {{url: string, title: string}|null} previous
     */
    #updateLinks(previous) {
        if (!previous || previous.title === '') {
            return
        }

        document.querySelectorAll(this.#linkSelector).forEach((link) => {
            link.href = previous.url

            const label = link.querySelector(this.#labelSelector)

            if (label) {
                label.textContent = previous.title
            }
        })
    }

    /**
     * Returns the title of the page, from its header or the document title.
     *
     * @returns {string}
     */
    #currentTitle() {
        const heading = document.querySelector(this.#titleSelector)?.textContent?.trim()

        if (heading) {
            return heading
        }

        return document.title.split(this.#titleSuffix)[0].trim()
    }

    /**
     * Returns this tab's stack of pages.
     *
     * @returns {Array<{url: string, title: string}>}
     */
    #read() {
        try {
            const stack = JSON.parse(window.sessionStorage.getItem(this.#storageKey) ?? '[]')

            return Array.isArray(stack) ? stack : []
        } catch {
            return []
        }
    }

    /**
     * Saves this tab's stack of pages.
     *
     * @param {Array<{url: string, title: string}>} stack
     */
    #write(stack) {
        try {
            window.sessionStorage.setItem(this.#storageKey, JSON.stringify(stack))
        } catch {
            // Back links keep their parent page when site data is blocked.
        }
    }
}
