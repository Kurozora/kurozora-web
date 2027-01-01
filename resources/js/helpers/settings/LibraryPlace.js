export default class LibraryPlace {
    #storageKey = 'libraryPlace'
    #cookieName = 'library_place'
    #cookieLifetime = 34560000

    constructor() {
        this.#writeCookie()

        document.addEventListener('livewire:navigated', () => this.#save())
        window.addEventListener('kurozora:page-changed', () => this.#save())
        window.addEventListener('kurozora:library-opened', () => this.#save())
    }

    /**
     * Saves the open library, and its status when it shows one at a time.
     */
    #save() {
        const library = document.querySelector('[data-library-keeps-place]')
        const [kind, list] = library?.dataset.library.split('.') ?? []

        // A stored page doesn't show the last status yet.
        if (kind === undefined || library.querySelector('[data-is-stored]')) {
            return
        }

        const place = localStorage.getItem(this.#storageKey) ?? ''
        const statuses = new Map(place.split('.').filter((part) => part.includes(':')).map((part) => part.split(':')))

        if (/^\d$/.test(list)) {
            statuses.set(kind, list)
        }

        localStorage.setItem(this.#storageKey, [kind, ...[...statuses].map((status) => status.join(':'))].join('.'))
        this.#writeCookie()
    }

    /**
     * Copies the place to the cookie the server reads.
     */
    #writeCookie() {
        const place = localStorage.getItem(this.#storageKey)

        if (place !== null) {
            document.cookie = `${this.#cookieName}=${place}; Path=/; Max-Age=${this.#cookieLifetime}; SameSite=Lax; Secure`
        }
    }
}
