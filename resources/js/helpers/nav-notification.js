// nav-notification.js

import NotificationBanner from './notification-banner'

export default class NavNotificationManager {
    #banner = new NotificationBanner()
    #events = ['.notification.created', '.notification.read', '.notification.deleted']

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
