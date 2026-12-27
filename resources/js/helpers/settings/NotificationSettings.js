import RadioRows from './RadioRows'

export default class NotificationSettings {
    #settings
    #groupingKey = 'notificationGrouping'
    #defaultGrouping = '0'
    #cookieName = 'notification_grouping'
    #cookieLifetime = 34560000

    constructor(settings) {
        this.#settings = settings
        this.#writeCookie()

        document.addEventListener('click', (event) => this.#onClick(event))
        document.addEventListener('change', (event) => this.#onChange(event))
        document.addEventListener('livewire:navigated', () => this.#render())
        document.addEventListener('kurozora:settings-pane-loaded', () => this.#render())
    }

    get #grouping() {
        return this.#settings.value(this.#groupingKey) ?? this.#defaultGrouping
    }

    #onClick(event) {
        const option = event.target.closest('[data-notification-grouping-option]')

        if (option) {
            this.#settings.save(this.#groupingKey, option.value)
            this.#writeCookie()
            this.#render()
        }
    }

    #onChange(event) {
        if (event.target.matches('[data-notifications-allowed]')) {
            this.#settings.save('notificationsAllowed', event.target.checked)
            this.#render()
        } else if (event.target.matches('[data-notification-badges]')) {
            this.#settings.setNotificationBadges(event.target.checked)
        }
    }

    #render() {
        for (const container of document.querySelectorAll('[data-notification-settings]')) {
            const allowsNotifications = this.#settings.allowsNotifications

            container.querySelector('[data-notifications-allowed]').checked = allowsNotifications
            container.querySelector('[data-notification-preferences]').hidden = !allowsNotifications
            container.querySelector('[data-notification-badges]').checked = this.#settings.notificationBadges
            RadioRows.pick(container.querySelectorAll('[data-notification-grouping-option]'), this.#grouping)
        }
    }

    #writeCookie() {
        const lifetime = this.#grouping === this.#defaultGrouping ? 0 : this.#cookieLifetime

        document.cookie = `${this.#cookieName}=${this.#grouping}; Path=/notifications; Max-Age=${lifetime}; SameSite=Lax; Secure`
    }
}
