// notification-banner.js

import Motion from './motion'

export default class NotificationBanner {
    #regionSelector = '[data-notification-banners]'
    #bannerSelector = '[data-notification-banner]'
    #enterDuration = 250
    #holdDuration = 5000
    #exitDuration = 200
    #retryDelay = 1500
    #banner = null
    #hideTimer = null

    constructor() {
        document.addEventListener('click', (event) => this.#onClick(event), true)
        document.addEventListener('mouseover', (event) => this.#onHover(event, true))
        document.addEventListener('mouseout', (event) => this.#onHover(event, false))
    }

    /**
     * Shows the notification with the given identifier.
     *
     * @param {string} id
     * @returns {Promise<void>}
     */
    async present(id) {
        if (!id || document.hidden || !window.settings.allowsNotifications || document.querySelector('[data-paginated="notifications"]')) {
            return
        }

        this.show(await this.#load(id) ?? await this.#loadLater(id))
    }

    /**
     * Shows the given banner.
     *
     * @param {?string} html
     */
    show(html) {
        const region = document.querySelector(this.#regionSelector)

        if (!html || !region) {
            return
        }

        clearTimeout(this.#hideTimer)
        region.innerHTML = html
        this.#banner = region.querySelector(this.#bannerSelector)
        this.#animate('normal', this.#enterDuration)
        this.#hideLater()
    }

    async #load(id) {
        const response = await fetch(`/notifications/${encodeURIComponent(id)}/banner`, { headers: { Accept: 'text/html' } })

        return response.ok ? await response.text() : null
    }

    async #loadLater(id) {
        await new Promise((resolve) => setTimeout(resolve, this.#retryDelay))

        return await this.#load(id)
    }

    #hideLater() {
        clearTimeout(this.#hideTimer)
        this.#hideTimer = setTimeout(() => this.#hide(), this.#holdDuration)
    }

    #hide() {
        const banner = this.#banner

        clearTimeout(this.#hideTimer)

        if (!banner) {
            return
        }

        this.#banner = null
        this.#animate('reverse', this.#exitDuration, banner).onfinish = () => banner.remove()
    }

    #animate(direction, duration, banner = this.#banner) {
        const offset = Motion.isReduced ? '0' : '-1rem'

        return banner.animate([
            { opacity: 0, transform: `translateY(${offset})` },
            { opacity: 1, transform: 'translateY(0)' },
        ], { duration, direction, easing: 'ease-out', fill: 'forwards' })
    }

    #onClick(event) {
        const banner = event.target.closest?.(this.#bannerSelector)

        if (!banner) {
            return
        }

        const mute = event.target.closest('[data-notification-banner-mute]')

        if (mute) {
            window.Livewire.dispatch(mute.dataset.notificationBannerMute, { enabled: false })
            window.dispatchEvent(new CustomEvent('present-notice', { detail: { kind: 'turned-off' } }))
            this.#hide()
        } else if (event.target.closest('[data-notification-banner-link]')) {
            if (banner.dataset.notificationBanner) {
                window.Livewire.dispatch('notifications-read', { ids: [banner.dataset.notificationBanner], read: true })
            }

            this.#hide()
        } else if (event.target.closest('[data-notification-banner-close]')) {
            this.#hide()
        }
    }

    #onHover(event, isHovering) {
        if (!this.#banner?.contains(event.target)) {
            return
        }

        if (isHovering) {
            clearTimeout(this.#hideTimer)
        } else {
            this.#hideLater()
        }
    }
}
