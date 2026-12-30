import {PasskeyExistsError, Passkeys, ServerError, UserCancelledError} from '@laravel/passkeys'

export default class PasskeyManager {
    constructor() {
        if (Passkeys.isSupported()) {
            document.documentElement.dataset.passkeysSupported = ''
        }

        document.addEventListener('click', (event) => this.#handleClick(event))
        document.addEventListener('input', (event) => this.#handleInput(event))
        document.addEventListener('submit', (event) => this.#handleSubmit(event))
        window.addEventListener('passkey-registration-requested', () => this.#addPasskey())
    }

    /**
     * Asks the user to confirm it's them with one of their passkeys.
     *
     * @param {string} [account] The account to confirm, when it isn't the current one.
     *
     * @returns {Promise<boolean>} Whether the user confirmed, or `false` when they cancel.
     */
    async confirmIdentity(account) {
        const query = account === undefined ? '' : `?${new URLSearchParams({ account })}`

        try {
            await Passkeys.verify({ routes: { options: `/passkeys/confirm/options${query}`, submit: `/passkeys/confirm${query}` } })
        } catch (error) {
            if (error instanceof UserCancelledError) {
                return false
            }

            throw error
        }

        return true
    }

    /**
     * Runs the passkey action of the clicked button.
     *
     * @param {MouseEvent} event
     */
    #handleClick(event) {
        const button = event.target.closest('[data-passkey-action="sign-in"]')

        if (button !== null) {
            this.#signIn(button)
        }
    }

    /**
     * Marks the sign-up form as having a password once one is typed.
     *
     * @param {InputEvent} event
     */
    #handleInput(event) {
        const form = event.target.form

        if (event.target.name === 'password' && form?.matches('[data-passkey-sign-up]')) {
            form.toggleAttribute('data-has-password', event.target.value !== '')
        }
    }

    /**
     * Joins with a passkey when the sign-up form is submitted without a password.
     *
     * @param {SubmitEvent} event
     */
    #handleSubmit(event) {
        const form = event.target

        if (!form.matches('[data-passkey-sign-up]') || !Passkeys.isSupported() || form.elements.password.value !== '') {
            return
        }

        event.preventDefault()
        this.#signUp(form)
    }

    /**
     * Signs in with a passkey.
     *
     * @param {HTMLElement} button
     */
    async #signIn(button) {
        const hasLocalLibrary = document.querySelector('[name="hasLocalLibrary"]')?.value === '1' ? 1 : 0

        await this.#run(button.closest('[data-passkey-scope]'), async () => {
            const { redirect } = await Passkeys.verify({
                routes: {
                    options: `/passkeys/sign-in/options?hasLocalLibrary=${hasLocalLibrary}`,
                    submit: '/passkeys/sign-in',
                },
            })

            window.location.assign(redirect)
        })
    }

    /**
     * Creates an account with the details in the given form and a new passkey.
     *
     * @param {HTMLFormElement} form
     */
    async #signUp(form) {
        await this.#run(form.querySelector('[data-passkey-scope]'), async () => {
            await this.#post('/passkeys/sign-up/account', {
                username: form.elements.username.value,
                email: form.elements.email.value,
                hasLocalLibrary: form.elements.hasLocalLibrary.value === '1',
            })

            const { redirect } = await Passkeys.register({
                name: form.dataset.passkeyName,
                routes: { options: '/passkeys/sign-up/options', submit: '/passkeys/sign-up' },
            })

            window.location.assign(redirect)
        })
    }

    /**
     * Adds a passkey to the signed-in user's account.
     */
    async #addPasskey() {
        const scope = document.querySelector('[data-passkey-registration]')

        await this.#run(scope, async () => {
            await Passkeys.register({
                name: scope.dataset.passkeyName,
                routes: { options: '/passkeys/options', submit: '/passkeys' },
            })

            window.Livewire.dispatch('passkey-registered')
        })
    }

    /**
     * Runs the given passkey ceremony and shows its error in the given scope.
     *
     * @param {HTMLElement} scope
     * @param {Function} ceremony
     */
    async #run(scope, ceremony) {
        const errorElement = scope.querySelector('[data-passkey-error]')
        errorElement.hidden = true

        try {
            await ceremony()
        } catch (error) {
            if (error instanceof UserCancelledError) {
                return
            }

            if (error instanceof PasskeyExistsError) {
                errorElement.textContent = errorElement.dataset.existsMessage
            } else if (error instanceof ServerError) {
                errorElement.textContent = error.message
            } else {
                throw error
            }

            errorElement.hidden = false
        }
    }

    /**
     * Posts the given data as JSON and throws the server's message when it fails.
     *
     * @param {string} url
     * @param {Object} data
     */
    async #post(url, data) {
        const response = await fetch(url, {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            },
            body: JSON.stringify(data),
        })

        if (!response.ok) {
            const { message, errors } = await response.json()
            throw new ServerError(errors ? Object.values(errors).flat().join(' ') : message, response.status)
        }
    }
}
