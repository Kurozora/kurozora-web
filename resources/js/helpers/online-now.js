// online-now.js

export default class OnlineNow {
    #selector = '[data-online-now]'
    #channelName = 'admin-presence-stats'
    #eventName = '.presence.changed'
    #resyncMilliseconds = 60000
    #clockMilliseconds = 5000
    #element = null
    #counts = null
    #updatedAt = null
    #timers = []
    #numberFormat = new Intl.NumberFormat(document.documentElement.lang || undefined)
    #relativeFormat = new Intl.RelativeTimeFormat(document.documentElement.lang || undefined, { numeric: 'auto' })
    #onConnectionChange = ({ current }) => this.#setStatus(current === 'connected' ? 'live' : current === 'connecting' ? 'connecting' : 'failed')

    constructor() {
        document.addEventListener('DOMContentLoaded', () => this.#start())
        document.addEventListener('livewire:navigated', () => this.#start())
        document.addEventListener('livewire:navigating', () => this.#stop())

        if (document.readyState !== 'loading') {
            this.#start()
        }
    }

    /**
     * Starts counting when the page shows the card.
     */
    #start() {
        const element = document.querySelector(this.#selector)

        if (element === this.#element) {
            return
        }

        this.#stop()
        this.#element = element

        if (!element) {
            return
        }

        if (!window.Echo) {
            this.#setStatus('failed')
            return
        }

        window.Echo.private(this.#channelName)
            .subscribed(() => {
                this.#setStatus('live')
                this.#seed()
            })
            .error(() => this.#setStatus('failed'))
            .listen(this.#eventName, (event) => this.#apply(event))
        window.Echo.connector?.pusher?.connection?.bind('state_change', this.#onConnectionChange)

        this.#seed()
        this.#timers.push(setInterval(() => this.#seed(), this.#resyncMilliseconds))
        this.#timers.push(setInterval(() => this.#renderUpdatedAt(), this.#clockMilliseconds))
    }

    /**
     * Stops listening and clears the timers.
     */
    #stop() {
        this.#timers.forEach((timer) => clearInterval(timer))
        this.#timers = []

        if (this.#element && window.Echo) {
            window.Echo.connector?.pusher?.connection?.unbind('state_change', this.#onConnectionChange)
            window.Echo.leave(this.#channelName)
        }

        this.#element = null
        this.#counts = null
        this.#updatedAt = null
    }

    /**
     * Replaces the counts with the server's.
     */
    async #seed() {
        const element = this.#element

        if (!element) {
            return
        }

        try {
            const response = await fetch(element.dataset.onlineEndpoint, {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            })

            if (!response.ok) {
                throw new Error(`The online counts failed to load with status ${response.status}.`)
            }

            const counts = await response.json()

            if (element !== this.#element) {
                return
            }

            this.#counts = counts
            this.#render()
        } catch (error) {
            console.error(error)
            this.#setStatus('failed')
        }
    }

    /**
     * Applies one arrival or departure.
     *
     * @param {{source: string, kind: string, delta: number}} event
     */
    #apply(event) {
        const group = this.#counts?.[event?.source]
        const key = event?.kind === 'signed_in' ? 'signed_in' : 'guests'

        if (!group || typeof event.delta !== 'number') {
            return
        }

        group[key] = Math.max(0, group[key] + event.delta)
        this.#render()
    }

    /**
     * Shows the counts.
     */
    #render() {
        const values = {
            'web.signed_in': this.#counts.web.signed_in,
            'web.guests': this.#counts.web.guests,
            'api.signed_in': this.#counts.api.signed_in,
            'api.guests': this.#counts.api.guests,
        }
        values.total = Object.values(values).reduce((sum, value) => sum + value, 0)

        this.#element.querySelectorAll('[data-online-count]').forEach((node) => {
            node.textContent = this.#numberFormat.format(values[node.dataset.onlineCount] ?? 0)
        })

        this.#updatedAt = Date.now()
        this.#renderUpdatedAt()
    }

    /**
     * Shows how long ago the counts changed.
     */
    #renderUpdatedAt() {
        if (!this.#element || this.#updatedAt === null) {
            return
        }

        const seconds = Math.round((this.#updatedAt - Date.now()) / 1000)
        const node = this.#element.querySelector('[data-online-updated]')
        const relativeTime = seconds > -60
            ? this.#relativeFormat.format(seconds > -5 ? 0 : seconds, 'second')
            : this.#relativeFormat.format(Math.round(seconds / 60), 'minute')

        node.textContent = this.#element.dataset.updatedTemplate.replace(':x', relativeTime)
        node.dateTime = new Date(this.#updatedAt).toISOString()
    }

    /**
     * Shows whether the counts are live.
     *
     * @param {string} status
     */
    #setStatus(status) {
        this.#element?.querySelectorAll('[data-online-status]').forEach((node) => {
            node.hidden = node.dataset.onlineStatus !== status
        })
    }
}
