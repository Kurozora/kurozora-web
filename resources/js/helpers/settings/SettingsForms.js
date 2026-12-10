export default class SettingsForms {
    constructor() {
        document.addEventListener('input', (event) => this.#onInput(event))
        document.addEventListener('click', (event) => this.#onClick(event))
    }

    #onInput(event) {
        const form = event.target.closest?.('[data-settings-form]')

        if (!form) {
            return
        }

        const isValid = [...form.querySelectorAll('input')].every((input) => input.checkValidity() && this.#matchesTarget(form, input))

        for (const action of form.querySelectorAll('[data-settings-form-action]')) {
            action.disabled = !isValid
        }
    }

    #matchesTarget(form, input) {
        const targetName = input.dataset.settingsFormMatches

        if (!targetName) {
            return true
        }

        return form.querySelector(`[data-settings-form-name="${targetName}"]`)?.value === input.value
    }

    #onClick(event) {
        const copyRow = event.target.closest('[data-settings-copy]')

        if (copyRow) {
            copyRow.closest('[data-settings-copy-field]')?.querySelector('input')?.select()
            navigator.clipboard?.writeText(copyRow.dataset.settingsCopy)
        }
    }
}
