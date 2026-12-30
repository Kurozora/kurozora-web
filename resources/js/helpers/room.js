// room.js

export default class RoomPage {
    #pageSource = 'kurozora-room-page'
    #extensionSource = 'kurozora-room-extension'
    #detectionTime = 1000
    #publicKey = null

    constructor() {
        document.addEventListener('submit', (event) => this.#onSubmit(event))
        document.addEventListener('click', (event) => this.#onClick(event))
        document.addEventListener('livewire:navigated', () => this.#detectExtension())
        window.addEventListener('message', (event) => this.#onMessage(event))

        this.#detectExtension()
    }

    get #form() {
        return document.querySelector('[data-room-form]')
    }

    /**
     * Asks the extension for the key it signs with.
     */
    #detectExtension() {
        if (!this.#form) {
            return
        }

        this.#publicKey = null
        this.#send({ type: 'hello' })

        setTimeout(() => {
            if (this.#publicKey === null) {
                this.#show('missing')
            }
        }, this.#detectionTime)
    }

    /**
     * Opens the room in Kurozora Connect.
     *
     * @param {MouseEvent} event
     */
    #onClick(event) {
        const button = event.target.closest('[data-room-connect]')

        if (button) {
            this.#show('connect')
            window.location.assign(button.dataset.roomConnect)
        }
    }

    /**
     * Joins the room of the submitted form.
     *
     * @param {SubmitEvent} event
     */
    async #onSubmit(event) {
        const form = event.target

        if (form !== this.#form) {
            return
        }

        event.preventDefault()

        if (this.#publicKey === null) {
            this.#show('missing')
            return
        }

        this.#show('joining')

        try {
            const response = await fetch(form.dataset.joinUrl, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: JSON.stringify({ name: form.elements.name?.value ?? null, public_key: this.#publicKey }),
            })
            const body = await response.json()

            if (response.ok) {
                this.#send({ type: 'join', invitation: body.data })
            } else {
                this.#show('failed', body.errors?.[0]?.detail ?? body.message)
            }
        } catch (error) {
            console.error(error)
            this.#show('failed')
        }
    }

    /**
     * Applies what the extension reports.
     *
     * @param {MessageEvent} event
     */
    #onMessage(event) {
        if (event.source !== window || event.data?.source !== this.#extensionSource || !this.#form) {
            return
        }

        if (event.data.type === 'key') {
            this.#publicKey = event.data.publicKey
            this.#show('ready')
        } else if (event.data.type === 'status') {
            this.#show(event.data.status, event.data.message)
        }
    }

    /**
     * Shows the message of a status.
     *
     * @param {string} status
     * @param {string|null} failure
     */
    #show(status, failure = null) {
        const board = document.querySelector('[data-room-status]')

        if (!board) {
            return
        }

        if (failure) {
            board.querySelector('[data-room-failure]').textContent = failure
        }

        board.dataset.roomStatus = status
        this.#form.querySelector('[data-room-join]').disabled = ['joining', 'joined', 'waiting', 'opened'].includes(status)
    }

    /**
     * Sends a message to the extension.
     *
     * @param {Object} message
     */
    #send(message) {
        window.postMessage({ source: this.#pageSource, ...message }, window.location.origin)
    }
}
