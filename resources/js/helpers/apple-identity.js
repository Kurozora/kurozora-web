export default class AppleIdentity {
    /**
     * The name shared by the Sign in with Apple window and the confirmation channel.
     *
     * @type {string}
     */
    static #name = 'apple-identity'

    /**
     * The channel the Sign in with Apple window confirms on.
     *
     * @type {BroadcastChannel}
     */
    #channel = new BroadcastChannel(AppleIdentity.#name)

    /**
     * The action that runs once the user confirms it's them.
     *
     * @type {?Function}
     */
    #onConfirmed = null

    constructor() {
        document.addEventListener('click', (event) => this.#confirmLivewireAction(event))
        this.#channel.addEventListener('message', () => this.#finishConfirming())
    }

    /**
     * Runs the given action once the user confirms it's them with Apple.
     *
     * @param {Function} onConfirmed
     */
    confirm(onConfirmed) {
        this.#onConfirmed = onConfirmed
        window.open('/siwa/confirm', AppleIdentity.#name, 'popup,width=600,height=700')
    }

    /**
     * Reports the Sign in with Apple result to the opening page.
     */
    static reportResult() {
        if (document.body.dataset.appleIdentityConfirmed === 'true') {
            new BroadcastChannel(AppleIdentity.#name).postMessage('confirmed')
        }

        window.close()
    }

    /**
     * Confirms the user's identity before calling the Livewire action of the clicked button.
     *
     * @param {MouseEvent} event
     */
    #confirmLivewireAction(event) {
        const button = event.target.closest('[data-confirms-with-apple]')

        if (button === null) {
            return
        }

        const component = window.Livewire.find(button.closest('[wire\\:id]').getAttribute('wire:id'))
        const action = button.dataset.confirmsWithApple

        this.confirm(() => component.$call(action))
    }

    /**
     * Runs the pending action once.
     */
    #finishConfirming() {
        const onConfirmed = this.#onConfirmed
        this.#onConfirmed = null
        onConfirmed?.()
    }
}
