// offline-controls.js

import LibraryOfflineStore from './library/LibraryOfflineStore'

export default class OfflineControls {
    #controlSelector = '[data-needs-connection]'
    #linkSelector = '[data-navigation-link]'
    #missingAttribute = 'data-is-missing'
    #reloadDelays = [1000, 2000, 4000, 8000]
    #reloadTimer = null

    /**
     * The paths that open without a connection.
     *
     * @type {Set}
     */
    #paths = new Set()

    /**
     * Whether requests can still fail because the connection just returned.
     *
     * @type {boolean}
     */
    #isReconnecting = false

    constructor() {
        for (const name of ['livewire:navigated', 'kurozora:settings-pane-loaded']) {
            document.addEventListener(name, () => this.render())
        }

        for (const name of ['online', 'offline', 'kurozora:page-changed', 'kurozora:library-opened']) {
            window.addEventListener(name, () => this.render())
        }

        window.addEventListener('online', () => this.#reloadImages())
        document.addEventListener('error', ({ target }) => this.#hideImage(target), true)
        document.addEventListener('load', ({ target }) => this.#showImage(target), true)
    }

    // MARK: - Controls
    /**
     * Turns off the controls and links that need a connection.
     */
    async render() {
        if (!navigator.onLine && 'caches' in window) {
            this.#paths = await LibraryOfflineStore.paths()
        }

        const isOffline = !navigator.onLine

        for (const control of document.querySelectorAll(this.#controlSelector)) {
            control.inert = isOffline
        }

        for (const link of document.querySelectorAll(this.#linkSelector)) {
            link.inert = isOffline && !this.#opens(link)
        }

        if (isOffline) {
            this.#hideMissingImages()
        }
    }

    #opens({ href }) {
        const { origin, pathname } = new URL(href, window.location.href)

        return origin === window.location.origin && this.#paths.has(pathname)
    }

    // MARK: - Images
    /**
     * Hides the images that failed before this page listened.
     */
    #hideMissingImages() {
        for (const image of document.images) {
            if (image.complete && image.currentSrc !== '' && image.naturalWidth === 0) {
                image.decode().catch(() => this.#hideImage(image))
            }
        }
    }

    /**
     * Leaves the color of an image that needs a connection.
     *
     * @param {EventTarget} target
     */
    #hideImage(target) {
        if (target instanceof HTMLImageElement && (!navigator.onLine || this.#isReconnecting)) {
            target.setAttribute(this.#missingAttribute, '')
        }
    }

    #showImage(target) {
        if (target instanceof HTMLImageElement) {
            target.removeAttribute(this.#missingAttribute)
        }
    }

    /**
     * Loads the missing images again until the connection had time to settle.
     *
     * @param {number[]} delays
     */
    #reloadImages(delays = this.#reloadDelays) {
        clearTimeout(this.#reloadTimer)
        this.#isReconnecting = navigator.onLine && delays.length > 0

        if (!navigator.onLine) {
            return
        }

        for (const image of document.querySelectorAll(`[${this.#missingAttribute}]`)) {
            if (image.complete) {
                const { src } = image
                image.src = src
            }
        }

        if (this.#isReconnecting) {
            const [delay, ...nextDelays] = delays
            this.#reloadTimer = setTimeout(() => this.#reloadImages(nextDelays), delay)
        }
    }
}
