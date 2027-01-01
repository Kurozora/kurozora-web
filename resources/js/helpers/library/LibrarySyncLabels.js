export default class LibrarySyncLabels {
    #sync
    #interval = 30000
    #justNow = 10
    #minutesPerHour = 60
    #hoursPerDay = 24

    constructor(sync) {
        this.#sync = sync

        for (const name of ['livewire:navigated', 'kurozora:settings-pane-loaded']) {
            document.addEventListener(name, () => this.render())
        }

        for (const name of ['kurozora:library-sync-progressed', 'kurozora:page-changed', 'storage', 'online', 'offline']) {
            window.addEventListener(name, () => this.render())
        }

        document.addEventListener('click', (event) => this.#onClick(event))
        setInterval(() => this.render(), this.#interval)
    }

    get #labels() {
        return JSON.parse(document.querySelector('[data-library-sync]')?.dataset.librarySyncLabels ?? '{}')
    }

    #onClick(event) {
        const button = event.target.closest?.('button[data-library-sync-now]')

        if (button) {
            this.#sync.sync({ isForced: true })
        }
    }

    /**
     * Shows whether the library is being synced and when it last was.
     */
    render() {
        if (!this.#sync.account) {
            return
        }

        const labels = this.#labels
        const { isSyncing, expectedCount } = this.#sync.progress
        const date = this.#date(labels)

        this.#write('[data-library-sync-status]', isSyncing ? labels.syncing : date)
        this.#write('[data-library-sync-date]', date)
        this.#write('[data-library-sync-detail]', isSyncing ? labels.syncing : '')

        for (const button of document.querySelectorAll('button[data-library-sync-now]')) {
            button.disabled = isSyncing || !navigator.onLine
        }

        for (const label of document.querySelectorAll('[data-library-sync-label]')) {
            label.hidden = !isSyncing || !(expectedCount > 0)
        }
    }

    #write(selector, text) {
        for (const label of document.querySelectorAll(selector)) {
            if (label.textContent !== text) {
                label.textContent = text
            }
        }
    }

    /**
     * Returns when the library was last synced.
     *
     * @param {Object} labels
     * @returns {string}
     */
    #date(labels) {
        const { syncedAt } = this.#sync

        if (syncedAt === null) {
            return labels.never
        }

        const minutes = Math.floor((Date.now() - syncedAt) / 60000)
        const hours = Math.floor(minutes / this.#minutesPerHour)

        if (minutes < this.#justNow) {
            return labels.now
        }

        if (hours < 1) {
            return labels.minutes.replace('__count__', minutes.toLocaleString())
        }

        if (hours < this.#hoursPerDay) {
            return (hours === 1 ? labels.hour : labels.hours).replace('__count__', hours.toLocaleString())
        }

        return labels.date.replace('__date__', new Date(syncedAt).toLocaleDateString(document.documentElement.lang, { dateStyle: 'medium' }))
    }
}
