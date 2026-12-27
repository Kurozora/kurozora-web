// subscription-sheet.js

export default class SubscriptionSheetManager {
    #id = 'subscription-sheet'

    constructor() {
        document.addEventListener('livewire:init', () => {
            window.Livewire.on('present-subscription-sheet', (payload) => this.present(payload))
        })

        window.addEventListener('present-subscription-sheet', (event) => this.present(event.detail))
        document.addEventListener('click', (event) => this.#onClick(event))
    }

    #onClick(event) {
        const trigger = event.target.closest('[data-subscription-sheet]')

        if (trigger) {
            this.present(JSON.parse(trigger.dataset.subscriptionSheet))
        }
    }

    /**
     * Presents the sheet when the page asks for a subscription before using its premium items.
     *
     * @param {HTMLElement} element
     * @returns {boolean} whether the sheet was presented
     */
    presentIfRequired(element) {
        const page = element.closest('[data-premium-subscription-sheet]')

        if (!page) {
            return false
        }

        this.present(JSON.parse(page.dataset.premiumSubscriptionSheet))
        return true
    }

    present(payload) {
        const { title, message, tipJarEnabled } = Array.isArray(payload) ? payload[0] ?? {} : payload ?? {}

        const titleElement = document.querySelector('[data-subscription-title]')
        const messageElement = document.querySelector('[data-subscription-message]')
        const availabilityElement = document.querySelector('[data-subscription-availability]')
        const tipJarElement = document.querySelector('[data-subscription-tip-jar]')

        if (!titleElement || !messageElement || !availabilityElement) {
            return
        }

        const container = availabilityElement.parentElement

        titleElement.textContent = title ?? ''
        messageElement.textContent = message ?? ''
        availabilityElement.textContent = tipJarEnabled
            ? container.dataset.subscriptionAvailabilityWithTipJar
            : container.dataset.subscriptionAvailabilityWithoutTipJar

        tipJarElement?.toggleAttribute('hidden', !tipJarEnabled)

        window.dispatchEvent(new CustomEvent('open-modal', { detail: { id: this.#id } }))
    }
}
