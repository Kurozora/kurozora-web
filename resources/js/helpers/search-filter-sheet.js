// search-filter-sheet.js

export default class SearchFilterSheet {
    #sheetSelector = '[data-search-filters]'
    #openSelector = '[data-search-filters-open]'
    #resetSelector = '[data-search-filters-reset]'
    #applySelector = '[data-search-filters-apply]'
    #groupSelector = '[data-filter-name]'
    #optionSelector = '[data-filter-option]'
    #rowSelector = '[data-filter-row]'
    #menuSelector = '[data-filter-menu]'
    #fieldSelector = 'input, select'
    #onApply = null

    /**
     * @param {(form: HTMLFormElement) => void} onApply - runs once the chosen filters are applied
     */
    constructor(onApply) {
        this.#onApply = onApply

        document.addEventListener('click', (event) => this.#onClick(event))
        document.addEventListener('input', (event) => this.#onInput(event))
        document.addEventListener('keydown', (event) => this.#onKeyDown(event))
    }

    /**
     * Whether the element belongs to a filter sheet.
     *
     * @param {Element} element
     *
     * @returns {boolean}
     */
    contains(element) {
        return element.closest(this.#sheetSelector) !== null
    }

    /**
     * The names and values of the chosen options in the form.
     *
     * @param {HTMLFormElement} form
     *
     * @returns {string[][]}
     */
    entries(form) {
        return [...form.querySelectorAll(this.#optionSelector)]
            .filter((option) => this.#state(option) !== '')
            .map((option) => {
                const prefix = this.#state(option) === 'excluded' ? '-' : ''

                return [option.closest(this.#groupSelector).dataset.filterName, prefix + option.dataset.filterOption]
            })
    }

    /**
     * Takes one choice out of the applied filters.
     *
     * @param {HTMLFormElement} form
     * @param {string} name
     * @param {string} value
     */
    remove(form, name, value) {
        const sheet = form.querySelector(this.#sheetSelector)

        for (const option of sheet.querySelectorAll(`[data-filter-name="${CSS.escape(name)}"] ${this.#optionSelector}`)) {
            if (option.dataset.filterOption === value) {
                option.dataset.applied = ''
            }
        }

        for (const field of sheet.querySelectorAll(this.#fieldSelector)) {
            if (field.name !== name) {
                continue
            }

            if (field.type === 'radio') {
                field.defaultChecked = false
            } else if (field.tagName === 'SELECT') {
                for (const option of field.options) {
                    option.defaultSelected = false
                }
            } else {
                field.defaultValue = ''
            }
        }
    }

    /**
     * Puts the filters back to the ones applied last.
     *
     * @param {HTMLFormElement} form
     */
    restore(form) {
        const sheet = form.querySelector(this.#sheetSelector)

        if (!sheet) {
            return
        }

        for (const option of sheet.querySelectorAll(this.#optionSelector)) {
            this.#setState(option, option.dataset.applied ?? '')
        }

        for (const field of sheet.querySelectorAll(this.#fieldSelector)) {
            if (field.type === 'radio') {
                field.checked = field.defaultChecked
            } else if (field.tagName === 'SELECT') {
                field.value = [...field.options].find((option) => option.defaultSelected)?.value ?? ''
            } else {
                field.value = field.defaultValue
            }
        }

        this.#update(sheet)
    }

    #onClick(event) {
        const button = event.target.closest('button, input[type="date"]')
        const form = button?.closest('form')

        if (!form) {
            return
        }

        if (button.matches(this.#openSelector)) {
            this.restore(form)
            return
        }

        const sheet = button.closest(this.#sheetSelector)

        if (!sheet) {
            return
        }

        if (button.matches(this.#optionSelector)) {
            this.#toggle(button)
        } else if (button.matches(this.#resetSelector)) {
            this.#clear(sheet)
        } else if (button.matches(this.#applySelector)) {
            this.#apply(form, sheet)
            return
        } else if (button.hasAttribute('data-filter-clear')) {
            button.closest(this.#rowSelector).querySelector(this.#fieldSelector).value = ''
        } else if (button.type === 'date') {
            this.#showPicker(button)
            return
        }

        this.#update(sheet)
    }

    #onInput(event) {
        const sheet = event.target.closest(this.#sheetSelector)

        if (sheet) {
            this.#update(sheet)
        }
    }

    #onKeyDown(event) {
        const sheet = event.target.closest(this.#sheetSelector)

        if (!sheet || event.key !== 'Enter' || event.isComposing || !event.target.matches('input')) {
            return
        }

        event.preventDefault()
        this.#apply(event.target.form, sheet)
    }

    #apply(form, sheet) {
        for (const option of sheet.querySelectorAll(this.#optionSelector)) {
            option.dataset.applied = this.#state(option)
        }

        for (const field of sheet.querySelectorAll(this.#fieldSelector)) {
            if (field.type === 'radio') {
                field.defaultChecked = field.checked
            } else if (field.tagName === 'SELECT') {
                const { value } = field

                for (const option of field.options) {
                    option.defaultSelected = option.value === value
                }

                field.value = value
            } else {
                field.defaultValue = field.value
            }
        }

        window.dispatchEvent(new CustomEvent('close-modal', { detail: { id: sheet.id } }))
        this.#onApply(form)
    }

    #clear(sheet) {
        for (const option of sheet.querySelectorAll(this.#optionSelector)) {
            this.#setState(option, '')
        }

        for (const field of sheet.querySelectorAll(this.#fieldSelector)) {
            if (field.type === 'radio') {
                field.checked = false
            } else {
                field.value = ''
            }
        }
    }

    #toggle(option) {
        const group = option.closest(this.#groupSelector)
        const state = this.#state(option)

        if (!group.hasAttribute('data-filter-single')) {
            this.#setState(option, { '': 'included', included: 'excluded', excluded: '' }[state])
            return
        }

        for (const sibling of group.querySelectorAll(this.#optionSelector)) {
            this.#setState(sibling, sibling === option && state === '' ? 'included' : '')
        }
    }

    #state(option) {
        if (option.hasAttribute('data-selected')) {
            return 'included'
        }

        return option.hasAttribute('data-excluded') ? 'excluded' : ''
    }

    #setState(option, state) {
        if (this.#state(option) === state) {
            return
        }

        const title = option.querySelector('[data-filter-title]')
        const isSelected = state === 'included'
        const isExcluded = state === 'excluded'

        option.toggleAttribute('data-selected', isSelected)
        option.toggleAttribute('data-excluded', isExcluded)

        if (option.closest(this.#menuSelector)) {
            option.setAttribute('aria-checked', String(isSelected))

            for (const mark of option.querySelectorAll('[data-filter-mark]')) {
                mark.classList.toggle('invisible', mark.dataset.filterMark !== state)
            }
        } else {
            option.setAttribute('aria-pressed', state === '' ? 'false' : 'true')
            this.#tint(option, isSelected)
            title.classList.toggle('line-through', isExcluded)
            title.classList.toggle('text-secondary', isExcluded)

            for (const detail of option.querySelectorAll('[data-filter-detail]')) {
                detail.classList.toggle('text-secondary', !isSelected)
            }
        }

        if (option.closest('[data-filter-single]')) {
            return
        }

        if (isExcluded) {
            option.setAttribute('aria-label', option.closest(this.#sheetSelector).dataset.excludeLabel.replace(':x', title.textContent.trim()))
        } else {
            option.removeAttribute('aria-label')
        }
    }

    #tint(button, isTinted) {
        button.classList.toggle('bg-tint', isTinted)
        button.classList.toggle('btn-text-tinted', isTinted)
        button.classList.toggle('bg-secondary', !isTinted)
        button.classList.toggle('hover:bg-tertiary', !isTinted)
    }

    #update(sheet) {
        for (const row of sheet.querySelectorAll(this.#rowSelector)) {
            this.#updateRow(row)
        }

        for (const menu of sheet.querySelectorAll(this.#menuSelector)) {
            this.#updateMenu(menu)
        }

        const isEmpty = [...sheet.querySelectorAll(this.#optionSelector)].every((option) => this.#state(option) === '')
            && [...sheet.querySelectorAll(this.#fieldSelector)].every((field) => field.type === 'radio' ? !field.checked : field.value === '')

        sheet.querySelector(this.#resetSelector).disabled = isEmpty
    }

    #updateRow(row) {
        const field = row.querySelector(this.#fieldSelector)
        const label = row.querySelector('[data-filter-value]')

        if (field.type === 'radio') {
            const rating = Number(row.querySelector('input:checked')?.value ?? 0)

            for (const star of row.querySelectorAll('input')) {
                const isFilled = Number(star.value) <= rating

                star.nextElementSibling.classList.toggle('text-tint', isFilled)
                star.nextElementSibling.classList.toggle('text-transparent', !isFilled)
            }
        } else if (field.tagName === 'SELECT') {
            label.textContent = field.selectedOptions[0]?.textContent.trim() ?? ''
        } else if (field.type === 'date') {
            label.textContent = field.value === '' ? label.dataset.filterValue : this.#formatDate(field.value)
            row.querySelector('[data-filter-clear]').classList.toggle('invisible', field.value === '')
            row.querySelector('[data-filter-chevrons]').classList.toggle('invisible', field.value !== '')
        }
    }

    #updateMenu(menu) {
        const options = [...menu.querySelectorAll(this.#optionSelector)]
        const picked = ['included', 'excluded'].flatMap((state) => options.filter((option) => this.#state(option) === state))
        const names = picked.map((option) => option.querySelector('[data-filter-title]').textContent.trim())
        const button = menu.querySelector('[data-filter-menu-button]')
        const value = menu.querySelector('[data-filter-menu-value]')
        const isSet = picked.length > 0

        value.textContent = names[0] ?? value.dataset.filterMenuValue
        value.classList.toggle('line-through', isSet && this.#state(picked[0]) === 'excluded')
        menu.querySelector('[data-filter-menu-count]').textContent = picked.length > 1 ? `+${picked.length - 1}` : ''
        menu.querySelector('[data-filter-menu-detail]').classList.toggle('text-secondary', !isSet)
        this.#tint(button, isSet)

        if (isSet) {
            const title = menu.querySelector('[data-filter-menu-title]').textContent.trim()
            const labels = picked.map((option, index) => option.getAttribute('aria-label') ?? names[index])

            button.setAttribute('aria-label', [title, ...labels].join(', '))
        } else {
            button.removeAttribute('aria-label')
        }
    }

    #formatDate(value) {
        return new Intl.DateTimeFormat(document.documentElement.lang || undefined, { dateStyle: 'medium', timeZone: 'UTC' }).format(new Date(value))
    }

    #showPicker(field) {
        try {
            field.showPicker?.()
        } catch (error) {
            // Browsers that open the picker on their own refuse a second request.
            if (!['InvalidStateError', 'NotAllowedError'].includes(error.name)) {
                throw error
            }
        }
    }
}
