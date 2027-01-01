// nav-notification.js

import NotificationBanner from './notification-banner'

export default class NavNotificationManager {
    #banner = new NotificationBanner()
    #events = ['.notification.created', '.notification.read', '.notification.deleted']
    #importTypes = ['library-import-finished', 'local-library-import-finished', 'library-import-unsupported']

    /**
     * Whether the live connection was made before.
     *
     * @type {boolean}
     */
    #wasConnected = false

    constructor() {
        this.#subscribe()
        document.addEventListener('livewire:init', () => {
            window.Livewire.on('notifications-updated', () => this.refresh())
            window.Livewire.on('episode-posts-found', ({ html }) => this.#banner.show(html))
        })
    }

    #element() {
        return document.querySelector('[data-nav-notification]')
    }

    #subscribe() {
        const element = this.#element()

        if (!element || !window.Echo) {
            return
        }

        const channel = window.Echo.private('users.' + element.dataset.navNotification)

        for (const event of this.#events) {
            channel.listen(event, () => this.refresh())
        }

        channel.listen('.notification.created', ({ id }) => this.#banner.present(id))
        this.#announceLibraryEvents(channel)
    }

    /**
     * Tells the page when the libraries may have changed.
     *
     * @param {Object} channel
     */
    #announceLibraryEvents(channel) {
        const announce = (name, detail) => window.dispatchEvent(new CustomEvent(`kurozora:${name}`, { detail }))

        channel.listen('.user.state.changed', (state) => announce('state-changed', state))
        channel.listen('.library.import.progressed', (progress) => announce('library-import-progressed', progress))
        channel.listen('.notification.created', ({ type }) => {
            if (this.#importTypes.includes(type)) {
                announce('library-import-ended')
            }
        })
        window.Echo.connector.pusher.connection.bind('connected', () => {
            if (this.#wasConnected) {
                announce('connection-restored')
            }

            this.#wasConnected = true
        })
    }

    async refresh() {
        const badges = document.querySelectorAll('[data-nav-notification-badge]')

        if (!badges.length) {
            return
        }

        const response = await fetch('/notifications/unread', { headers: { Accept: 'application/json' } })

        if (!response.ok) {
            return
        }

        const { hasUnread } = await response.json()

        badges.forEach((badge) => badge.hidden = !hasUnread)
    }
}
