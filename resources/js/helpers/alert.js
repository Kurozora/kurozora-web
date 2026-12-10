// alert.js

export default class AlertManager {
    #id = 'alert'
    #flashMessageDuration = 2500
    #scheduledFlashMessages = new WeakSet()

    constructor() {
        document.addEventListener('livewire:init', () => {
            window.Livewire.on('present-alert', (payload) => this.present(payload))
        })

        window.addEventListener('present-alert', (event) => this.present(event.detail))
        document.addEventListener('livewire:navigated', () => this.#scheduleFlashMessages())

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', () => this.#scheduleFlashMessages())
        } else {
            this.#scheduleFlashMessages()
        }

        document.addEventListener('click', (event) => this.#onClick(event))
    }

    #scheduleFlashMessages() {
        for (const flashMessage of document.querySelectorAll('[data-flash-message]')) {
            if (this.#scheduledFlashMessages.has(flashMessage)) {
                continue
            }

            this.#scheduledFlashMessages.add(flashMessage)
            setTimeout(() => this.#dismissFlashMessage(flashMessage), this.#flashMessageDuration)
        }
    }

    #dismissFlashMessage(flashMessage) {
        if (!flashMessage?.isConnected) {
            return
        }

        flashMessage.addEventListener('transitionend', () => flashMessage.remove(), { once: true })
        flashMessage.classList.add('opacity-0')
    }

    #onClick(event) {
        const closeButton = event.target.closest('[data-flash-message-close]')

        if (closeButton) {
            this.#dismissFlashMessage(closeButton.closest('[data-flash-message]'))
        }
    }

    present(payload) {
        const { title, message } = Array.isArray(payload) ? payload[0] ?? {} : payload ?? {}

        const titleElement = document.querySelector('[data-alert-title]')
        const messageElement = document.querySelector('[data-alert-message]')

        if (!titleElement || !messageElement) {
            return
        }

        titleElement.textContent = title ?? ''
        messageElement.textContent = message ?? ''

        window.dispatchEvent(new CustomEvent('open-modal', { detail: { id: this.#id } }))
    }
}
