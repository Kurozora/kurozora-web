export default class FamilySettings {
    constructor() {
        document.addEventListener('input', (event) => this.#onInput(event))
    }

    #onInput(event) {
        const emailInput = event.target

        if (!emailInput.matches('[data-family-invitation-email]')) {
            return
        }

        const sendButton = emailInput.closest('[data-family-invitation]')?.querySelector('[data-family-invitation-send]')

        if (sendButton) {
            sendButton.disabled = !emailInput.checkValidity()
        }
    }
}
