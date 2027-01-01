// search-bar.js

import SearchFilterSheet from './search-filter-sheet'

export default class SearchBarManager {
    #formSelector = 'form[data-search-bar]'
    #typedSelector = 'input:not([type="checkbox"]):not([type="radio"]):not([type="hidden"]), textarea'
    #buttonSelector = '[data-search-choice], [data-search-reset], [data-search-chip]'
    #delay = 500
    #timers = new WeakMap()
    #paginationManager = null
    #filterSheet = new SearchFilterSheet((form) => this.submit(form))

    constructor(paginationManager) {
        this.#paginationManager = paginationManager

        document.addEventListener('input', (event) => this.#onInput(event))
        document.addEventListener('change', (event) => this.#onChange(event))
        document.addEventListener('submit', (event) => this.#onSubmit(event))
        document.addEventListener('click', (event) => this.#onClick(event))
    }

    #onInput(event) {
        const form = event.target.closest(this.#formSelector)

        if (!form || !event.target.matches(this.#typedSelector) || this.#filterSheet.contains(event.target)) {
            return
        }

        clearTimeout(this.#timers.get(form))
        this.#timers.set(form, setTimeout(() => this.submit(form), this.#delay))
    }

    #onChange(event) {
        const form = event.target.closest(this.#formSelector)

        if (!form || event.target.matches(this.#typedSelector) || this.#filterSheet.contains(event.target)) {
            return
        }

        this.submit(form)
    }

    #onSubmit(event) {
        if (!event.target.matches(this.#formSelector)) {
            return
        }

        event.preventDefault()
        this.submit(event.target)
    }

    #onClick(event) {
        const button = event.target.closest(this.#buttonSelector)
        const form = button?.form?.matches(this.#formSelector) ? button.form : button?.closest(this.#formSelector)

        if (!form) {
            return
        }

        event.preventDefault()

        if (button.dataset.searchChip !== undefined) {
            this.#filterSheet.remove(form, button.dataset.searchChip, button.value)
            button.remove()
        } else if (button.dataset.searchChoice !== undefined) {
            if (button.dataset.searchChoice.startsWith('order[')) {
                this.#reset(form, 'order')
            }

            form.elements[button.dataset.searchChoice].value = button.value
        } else {
            this.#reset(form, button.dataset.searchReset)
        }

        this.submit(form)
    }

    #reset(form, group) {
        for (const control of form.elements) {
            if (!control.name.startsWith(group + '[')) {
                continue
            }

            if (control.multiple) {
                for (const option of control.options) {
                    option.selected = false
                }
            } else {
                control.value = ''
            }
        }
    }

    submit(form) {
        clearTimeout(this.#timers.get(form))

        if (form.hasAttribute('data-search-idle') && form.elements.q.value.trim() === '') {
            this.#paginationManager.cancel(form)
            this.#selectType(form)
            return
        }

        this.#filterSheet.restore(form)

        const url = this.#url(form)
        const event = new CustomEvent('kurozora:searching', { bubbles: true, cancelable: true, detail: { url } })

        if (form.dispatchEvent(event)) {
            this.#paginationManager.load(form, url, { history: 'replace' })
        }
    }

    /**
     * Shows the chosen type among the types the chosen scope offers.
     *
     * @param {HTMLFormElement} form
     */
    #selectType(form) {
        const { scope, type } = form.elements
        const buttons = [...form.querySelectorAll('[data-search-choice="type"]')]

        for (const button of buttons) {
            button.hidden = scope.value !== '' && button.hasAttribute('data-search-catalog-only')
        }

        if (buttons.some((button) => button.value === type.value && button.hidden)) {
            type.value = ''
        }

        const selected = buttons.find((button) => button.getAttribute('aria-pressed') === 'true')
        const chosen = buttons.find((button) => button.value === type.value)

        for (const attribute of ['class', 'aria-pressed']) {
            const value = selected.getAttribute(attribute)

            selected.setAttribute(attribute, chosen.getAttribute(attribute))
            chosen.setAttribute(attribute, value)
        }
    }

    #url(form) {
        const url = new URL(form.action)
        const params = new URLSearchParams()

        for (const [name, value] of [...new FormData(form), ...this.#filterSheet.entries(form)]) {
            if (value !== '') {
                params.append(name, value)
            }
        }

        url.search = params.toString()

        return url.href
    }
}
