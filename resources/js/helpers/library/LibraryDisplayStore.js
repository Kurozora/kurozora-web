export default class LibraryDisplayStore {
    #settings
    #storageKey = 'libraryDisplays'
    #cookieName = 'library_display'
    #cookieLifetime = 34560000
    #narrowScreen = window.matchMedia('(max-width: 639px)')

    /**
     * The displays chosen while visiting other people's libraries.
     *
     * @type {Map}
     */
    #visits = new Map()

    constructor(settings, onScreenChange) {
        this.#settings = settings
        this.writeCookie()

        this.#narrowScreen.addEventListener('change', () => {
            this.writeCookie()
            onScreenChange()
        })
        document.addEventListener('livewire:navigating', () => this.#forgetVisits())
        window.addEventListener('pagehide', () => this.#forgetVisits())
    }

    get #displays() {
        return this.#settings.value(this.#storageKey) ?? {}
    }

    /**
     * Returns the stored display of a list.
     *
     * @param {string} key
     * @param {boolean} isOwner
     * @returns {string}
     */
    value(key, isOwner) {
        return (isOwner ? null : this.#visits.get(key)) ?? this.#displays[key] ?? ''
    }

    /**
     * Returns the display the server draws for a list.
     *
     * @param {string} key
     * @param {boolean} isOwner
     * @returns {string}
     */
    drawnValue(key, isOwner) {
        return this.#fitToScreen(this.value(key, isOwner))
    }

    /**
     * Stores the display of a list.
     *
     * @param {string} key
     * @param {string} value
     * @param {boolean} isOwner
     */
    save(key, value, isOwner) {
        if (isOwner) {
            const displays = { ...this.#displays, [key]: value }

            if (value === '') {
                delete displays[key]
            }

            this.#settings.save(this.#storageKey, displays)
        } else {
            this.#visits.set(key, value)
        }

        this.writeCookie()
    }

    #fitToScreen(value) {
        return this.#narrowScreen.matches ? value.replace(/^3\./, '3n.') : value
    }

    #forgetVisits() {
        if (this.#visits.size > 0) {
            this.#visits.clear()
            this.writeCookie()
        }
    }

    /**
     * Copies the displays to the cookie the server reads.
     */
    writeCookie() {
        const entries = [
            ...Object.entries(this.#displays).map(([key, value]) => `${key}.${this.#fitToScreen(value)}`),
            ...[...this.#visits].map(([key, value]) => `v${key}.${this.#fitToScreen(value)}`),
        ]

        document.cookie = `${this.#cookieName}=${entries.join('~')}; Path=/profile; Max-Age=${entries.length > 0 ? this.#cookieLifetime : 0}; SameSite=Lax; Secure`
    }
}
