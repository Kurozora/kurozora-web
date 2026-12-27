export default class ReleaseReminders {
    #settings
    #isOnKey = 'releaseReminders'
    #askedAtKey = 'releaseRemindersAskedAt'
    #askInterval = 7 * 24 * 60 * 60 * 1000

    constructor(settings) {
        this.#settings = settings

        document.addEventListener('change', (event) => this.#onChange(event))
        document.addEventListener('click', (event) => this.#onClick(event))
        document.addEventListener('click', (event) => this.#onAskingClick(event), true)
        window.addEventListener('kurozora:reminder-turned-on', () => this.#ask())
        document.addEventListener('livewire:navigated', () => this.#render())
        document.addEventListener('kurozora:settings-pane-loaded', () => this.#render())
    }

    get #element() {
        return document.querySelector('[data-release-reminders]')
    }

    get #isSupported() {
        return 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window
    }

    get #isOn() {
        return this.#settings.value(this.#isOnKey) !== false
    }

    get #wasAskedRecently() {
        return Date.now() - (this.#settings.value(this.#askedAtKey) ?? 0) < this.#askInterval
    }

    get #needsHomeScreen() {
        const isIPhoneOrIPad = /iPhone|iPad|iPod/.test(navigator.userAgent) || (navigator.userAgent.includes('Macintosh') && navigator.maxTouchPoints > 1)

        return !this.#isSupported && isIPhoneOrIPad && navigator.standalone !== true
    }

    async #render() {
        const element = this.#element

        for (const hint of document.querySelectorAll('[data-release-reminders-home-screen-hint]')) {
            hint.hidden = !this.#needsHomeScreen
        }

        if (!this.#isSupported) {
            this.#updateControls(false, false)
            return
        }

        if (!element) {
            this.#updateControls(true, Notification.permission === 'granted' && this.#isOn)
            return
        }

        const subscription = await this.#subscription() ?? await this.#subscribeByDefault().catch((error) => {
            console.error('Turning on release reminders failed:', error)
            return null
        })

        if (subscription && !element.hasAttribute('data-release-reminders-attached')) {
            await this.#attach(subscription).catch((error) => console.error('Linking release reminders failed:', error))
        }

        this.#updateControls(true, subscription !== null)
    }

    #updateControls(isEnabled, isChecked) {
        for (const checkbox of document.querySelectorAll('[data-release-reminders-checkbox]')) {
            checkbox.disabled = !isEnabled
            checkbox.checked = isChecked
        }

        this.#updateTestButtons(isChecked)
    }

    #updateTestButtons(isEnabled) {
        for (const button of document.querySelectorAll('[data-release-reminders-test]')) {
            button.disabled = !isEnabled
        }
    }

    async #subscription() {
        if (Notification.permission !== 'granted') {
            return null
        }

        const registration = await navigator.serviceWorker.getRegistration()

        return await registration?.pushManager.getSubscription() ?? null
    }

    async #subscribeByDefault() {
        if (Notification.permission !== 'granted' || !this.#isOn) {
            return null
        }

        return await this.#subscribe()
    }

    #ask() {
        if (!this.#element || !this.#isSupported || Notification.permission !== 'default' || !this.#isOn || this.#wasAskedRecently) {
            return
        }

        this.#settings.save(this.#askedAtKey, Date.now())

        Notification.requestPermission()
            .then(() => this.#render())
            .catch((error) => console.error('Asking for release reminders failed:', error))
    }

    #onAskingClick(event) {
        if (event.target.closest?.('[data-release-reminders-ask], [data-settings-row="reminders"]')) {
            this.#ask()
        }
    }

    async #onChange(event) {
        const checkbox = event.target.closest?.('[data-release-reminders-checkbox]')

        if (!checkbox) {
            return
        }

        this.#settings.save(this.#isOnKey, checkbox.checked)
        checkbox.disabled = true

        try {
            checkbox.checked = checkbox.checked ? await this.#turnOn() : !(await this.#turnOff())
        } catch (error) {
            console.error('Changing release reminders failed:', error)
            checkbox.checked = await this.#subscription() !== null
        } finally {
            checkbox.disabled = false
            this.#updateTestButtons(checkbox.checked)
        }
    }

    async #onClick(event) {
        const button = event.target.closest?.('[data-release-reminders-test]')

        if (!button) {
            return
        }

        try {
            await this.#request('POST', button.dataset.releaseRemindersTestUrl)
        } catch (error) {
            console.error('Sending a test reminder failed:', error)
        }
    }

    async #turnOn() {
        if (await Notification.requestPermission() !== 'granted') {
            return false
        }

        // Guests are subscribed after signing in.
        if (!this.#element) {
            return true
        }

        const subscription = await this.#subscribe()

        try {
            await this.#attach(subscription)
        } catch (error) {
            await subscription.unsubscribe()
            throw error
        }

        return true
    }

    async #turnOff() {
        const subscription = await this.#subscription()

        if (subscription) {
            if (this.#element) {
                await this.#request('DELETE', this.#element.dataset.releaseRemindersUrl, { endpoint: subscription.endpoint })
            }

            await subscription.unsubscribe()
        }

        this.#element?.removeAttribute('data-release-reminders-attached')

        return true
    }

    async #subscribe() {
        const registration = await navigator.serviceWorker.ready

        return await registration.pushManager.subscribe({
            userVisibleOnly: true,
            applicationServerKey: this.#applicationServerKey(),
        })
    }

    async #attach(subscription) {
        const { endpoint, keys } = subscription.toJSON()
        const contentEncoding = (PushManager.supportedContentEncodings ?? []).includes('aes128gcm') ? 'aes128gcm' : 'aesgcm'

        await this.#request('POST', this.#element.dataset.releaseRemindersUrl, { endpoint, keys, contentEncoding })
        this.#element.setAttribute('data-release-reminders-attached', '')
    }

    async #request(method, url, body = {}) {
        const response = await fetch(url, {
            method,
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
            },
            body: JSON.stringify(body),
        })

        if (!response.ok) {
            throw new Error(`Release reminders request failed with status ${response.status}`)
        }
    }

    #applicationServerKey() {
        const base64 = this.#element.dataset.releaseRemindersKey.replace(/-/g, '+').replace(/_/g, '/')
        const padded = base64.padEnd(Math.ceil(base64.length / 4) * 4, '=')

        return Uint8Array.from(atob(padded), (character) => character.charCodeAt(0))
    }
}
