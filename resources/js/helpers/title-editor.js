// title-editor.js

export default class TitleEditor {
    #switches = [
        { property: 'section', button: 'editSection', panel: 'editSectionPanel' },
        { property: 'locale', button: 'editLocale', panel: 'editLocalePanel' },
    ]

    constructor() {
        document.addEventListener('click', (event) => this.#onClick(event))
        document.addEventListener('input', (event) => this.#onInput(event))
    }

    #onClick(event) {
        for (const { property, button, panel } of this.#switches) {
            const target = event.target.closest(`[data-${this.#attribute(button)}]`)

            if (target) {
                this.#select(target, property, target.dataset[button], [button, panel])
                return
            }
        }
    }

    #onInput(event) {
        const search = event.target.closest('[data-edit-language-search]')

        if (!search) {
            return
        }

        const query = search.value.trim().toLocaleLowerCase()

        for (const option of search.closest('details').querySelectorAll('[data-edit-language-option]')) {
            option.hidden = query !== '' && !option.textContent.toLocaleLowerCase().includes(query)
        }
    }

    #select(target, property, value, datasetKeys) {
        const root = target.closest('[wire\\:id]')

        if (!root) {
            return
        }

        const selector = datasetKeys.map((key) => `[data-${this.#attribute(key)}]`).join(', ')

        for (const element of root.querySelectorAll(selector)) {
            const elementValue = datasetKeys.map((key) => element.dataset[key]).find((item) => item !== undefined)
            element.toggleAttribute('data-selected', elementValue === value)
        }

        window.Livewire.find(root.getAttribute('wire:id'))?.$set(property, value, false)
    }

    #attribute(datasetKey) {
        return datasetKey.replace(/[A-Z]/g, (letter) => '-' + letter.toLowerCase())
    }
}
