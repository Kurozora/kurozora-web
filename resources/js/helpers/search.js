// search.js

export default class SearchManager {
    #url = '/search/suggestions'
    #delay = 300
    #timers = new WeakMap()
    #controllers = new WeakMap()
    #shownQueries = new WeakMap()

    constructor() {
        document.addEventListener('input', (event) => this.#onInput(event))
        document.addEventListener('focusin', (event) => this.#onFocus(event))
    }

    #onFocus(event) {
        const input = event.target.closest('[data-search-input]')
        const results = input && this.#scope(input).querySelector('[data-search-results]')

        if (results?.childElementCount === 0) {
            this.search(input)
        }
    }

    #onInput(event) {
        const input = event.target.closest('[data-search-input]')

        if (!input) {
            return
        }

        clearTimeout(this.#timers.get(input))

        this.#timers.set(input, setTimeout(() => this.search(input), this.#delay))
    }

    #scope(element) {
        return element.closest('[data-search-scope]') ?? document
    }

    async search(input) {
        const scope = this.#scope(input)
        const results = scope.querySelector('[data-search-results]')
        const spinner = scope.querySelector('[data-search-spinner]')

        if (!results) {
            return
        }

        this.#controllers.get(input)?.abort()

        const query = input.value.trim()

        if (results.childElementCount > 0 && this.#shownQueries.get(input) === query) {
            spinner?.toggleAttribute('hidden', true)
            return
        }

        const controller = new AbortController()
        this.#controllers.set(input, controller)

        spinner?.toggleAttribute('hidden', false)

        try {
            const response = await fetch(this.#url + '?q=' + encodeURIComponent(query), {
                headers: { Accept: 'text/html' },
                signal: controller.signal,
            })

            if (!response.ok) {
                return
            }

            results.innerHTML = await response.text()
            this.#shownQueries.set(input, query)
        } catch (error) {
            if (error.name !== 'AbortError') {
                throw error
            }
        } finally {
            if (!controller.signal.aborted) {
                spinner?.toggleAttribute('hidden', true)
            }
        }
    }

    reset(element) {
        const scope = element?.closest('[data-search-scope]') ?? document
        const input = scope.querySelector('[data-search-input]')

        if (input) {
            input.value = ''
            this.search(input)
        }
    }
}
