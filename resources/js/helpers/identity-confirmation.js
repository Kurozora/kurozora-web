export default class IdentityConfirmation {
    constructor() {
        document.addEventListener('click', (event) => this.#handleClick(event))
    }

    /**
     * Runs the given action once the user confirms it's them with the chosen method.
     *
     * @param {HTMLElement} confirmation
     * @param {Function} onConfirmed
     */
    async confirm(confirmation, onConfirmed) {
        const errorElement = confirmation.querySelector('[data-identity-error]')
        errorElement.hidden = true

        switch (confirmation.dataset.identityMethod) {
            case 'passkey':
                try {
                    if (await window.passkeyManager.confirmIdentity(confirmation.dataset.identityAccount)) {
                        onConfirmed()
                    }
                } catch (error) {
                    errorElement.textContent = error.message
                    errorElement.hidden = false
                }
                break
            case 'apple':
                window.appleIdentity.confirm(onConfirmed)
                break
            default:
                onConfirmed()
        }
    }

    /**
     * Switches methods or confirms the Livewire action of the clicked button.
     *
     * @param {MouseEvent} event
     */
    #handleClick(event) {
        const option = event.target.closest('[data-identity-method-option]')

        if (option !== null) {
            this.#switchMethod(option.closest('[data-identity-confirmation]'), option.dataset.identityMethodOption)
            return
        }

        const button = event.target.closest('[data-confirms-identity]')

        if (button !== null) {
            const componentElement = button.closest('[wire\\:id]')
            const component = window.Livewire.find(componentElement.getAttribute('wire:id'))

            this.confirm(componentElement.querySelector('[data-identity-confirmation]'), () => component.$call(button.dataset.confirmsIdentity))
        }
    }

    /**
     * Shows the given method in the given confirmation.
     *
     * @param {HTMLElement} confirmation
     * @param {string} method
     */
    #switchMethod(confirmation, method) {
        confirmation.dataset.identityMethod = method
        confirmation.querySelector('[data-identity-error]').hidden = true

        if (method === 'password') {
            confirmation.querySelector('[data-identity-password]')?.focus()
        }
    }
}
