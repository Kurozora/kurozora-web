import LibraryDatabase from './LibraryDatabase'

export default class LibraryOutbox {
    /**
     * The kinds of changes the server knows.
     *
     * @type {Object}
     */
    static changes = { status: 0, removal: 1, favorite: 2, reminder: 3, hidden: 4, rating: 5 }

    #address = '/me/library/changes'
    #storeName = 'operations'
    #batchSize = 500
    #maximumAttempts = 5
    #throttleDelay = 60000
    #maximumDelay = 3600000
    #waitingStatuses = [401, 409, 419]

    /**
     * The number of times the server couldn't be reached in a row.
     *
     * @type {number}
     */
    #failureCount = 0

    /**
     * The time a throttled server takes changes again.
     *
     * @type {number}
     */
    #throttledUntil = 0

    /**
     * The time the next try is due after a failure.
     *
     * @type {number}
     */
    #retryAt = 0

    // MARK: - Queue
    /**
     * Queues a change to titles.
     *
     * @param {string} account
     * @param {Object} operation
     */
    async add(account, { change, kind, slugs, value, time }) {
        const wanted = new Set(slugs)

        await LibraryDatabase.perform(this.#storeName, 'readwrite', (store) => {
            const request = store.getAll()

            request.onsuccess = () => {
                for (const operation of request.result) {
                    const isSameTitle = operation.account === account && operation.kind === kind && wanted.has(operation.slug)

                    if (isSameTitle && this.#replaces(change, operation.change)) {
                        store.delete(operation.id)
                    }
                }

                for (const slug of wanted) {
                    store.add({ account, change, kind, slug, value, time, attempts: 0 })
                }
            }
        })
    }

    /**
     * Whether a new change makes a waiting one of the same title pointless.
     *
     * @param {number} change
     * @param {number} waitingChange
     * @returns {boolean}
     */
    #replaces(change, waitingChange) {
        const { status, removal } = LibraryOutbox.changes

        return change === waitingChange || change === removal || (change === status && waitingChange === removal)
    }

    #operations() {
        return LibraryDatabase.perform(this.#storeName, 'readonly', (store, resolve) => {
            const request = store.getAll()

            request.onsuccess = () => resolve(request.result)
        })
    }

    /**
     * Returns the changes of an account that wait to be sent.
     *
     * @param {string} account
     * @returns {Promise<Object[]>}
     */
    async waiting(account) {
        return (await this.#operations()).filter((operation) => operation.account === account)
    }

    /**
     * Returns the accounts with changes that wait to be sent.
     *
     * @returns {Promise<string[]>}
     */
    async accounts() {
        return [...new Set((await this.#operations()).map(({ account }) => account))]
    }

    /**
     * Drops the changes of an account that wait to be sent.
     *
     * @param {string} account
     */
    async clear(account) {
        await this.#remove(await this.waiting(account))
    }

    async #remove(operations) {
        await LibraryDatabase.perform(this.#storeName, 'readwrite', (store) => {
            for (const { id } of operations) {
                store.delete(id)
            }
        })
    }

    async #countAttempt(operations) {
        await LibraryDatabase.perform(this.#storeName, 'readwrite', (store) => {
            for (const { id } of operations) {
                const request = store.get(id)

                request.onsuccess = () => {
                    if (request.result) {
                        store.put({ ...request.result, attempts: request.result.attempts + 1 })
                    }
                }
            }
        })
    }

    // MARK: - Sending
    /**
     * The time in milliseconds until changes can be sent again.
     *
     * @returns {number}
     */
    get delay() {
        return Math.max(0, this.#throttledUntil - Date.now(), this.#retryAt - Date.now())
    }

    /**
     * Sends the waiting changes of an account and returns what came of them.
     *
     * @param {string} account
     * @param {Object} options
     * @returns {Promise<Object>}
     */
    async send(account, { isForced = false, keepsRefused = false } = {}) {
        const outcome = { hasSent: false, hasRated: false, refusedKinds: new Set(), alerts: [] }

        if (this.#throttledUntil > Date.now() || (!isForced && this.#retryAt > Date.now())) {
            return outcome
        }

        let operations = await this.waiting(account)

        while (operations.length > 0 && await this.#sendAll(account, operations, outcome, keepsRefused)) {
            operations = await this.waiting(account)
        }

        return outcome
    }

    /**
     * Sends changes in order and returns whether every one of them was settled.
     *
     * @param {string} account
     * @param {Object[]} operations
     * @param {Object} outcome
     * @param {boolean} keepsRefused
     * @returns {Promise<boolean>}
     */
    async #sendAll(account, operations, outcome, keepsRefused) {
        let attempts = 0

        this.#retryAt = 0

        for (const batch of this.#batches(operations)) {
            const { status, alert, retryAfter } = await this.#post(account, batch)

            if (status === null) {
                this.#failureCount++
                this.#postpone(this.#failureCount)
                return false
            }

            this.#failureCount = 0

            if (status === 429) {
                this.#throttledUntil = Date.now() + (retryAfter * 1000 || this.#throttleDelay)
                return false
            }

            if (this.#waitingStatuses.includes(status)) {
                this.#postpone(this.#maximumAttempts)
                return false
            }

            if (status < 300 && !alert) {
                await this.#remove(batch)
                outcome.hasSent = true
                outcome.hasRated ||= batch[0].change === LibraryOutbox.changes.rating
            } else if (keepsRefused) {
                return false
            } else if (status < 500 || batch[0].attempts + 1 >= this.#maximumAttempts) {
                await this.#remove(batch)
                outcome.refusedKinds.add(batch[0].kind)
                outcome.alerts.push(...(alert ? [alert] : []))
                console.error(`The server refused a library change: ${status}`)
            } else {
                await this.#countAttempt(batch)
                attempts = Math.max(attempts, batch[0].attempts + 1)
            }
        }

        if (attempts > 0) {
            this.#postpone(attempts)
        }

        return attempts === 0
    }

    #postpone(attempts) {
        this.#retryAt = Date.now() + Math.min(2 ** attempts * 1000, this.#maximumDelay)
    }

    /**
     * Returns consecutive changes that can go in one request together.
     *
     * @param {Object[]} operations
     * @returns {Object[][]}
     */
    #batches(operations) {
        const batches = []

        for (const operation of operations) {
            const batch = batches.at(-1)
            const isSame = batch !== undefined
                && operation.change !== LibraryOutbox.changes.rating
                && ['change', 'kind', 'value', 'attempts'].every((field) => batch[0][field] === operation[field])

            if (isSame && batch.length < this.#batchSize) {
                batch.push(operation)
            } else {
                batches.push([operation])
            }
        }

        return batches
    }

    /**
     * Sends one request and returns its answer, without a status when the server can't be reached.
     *
     * @param {string} account
     * @param {Object[]} batch
     * @returns {Promise<Object>}
     */
    async #post(account, batch) {
        const [{ change, kind, value }] = batch

        try {
            const response = await fetch(this.#address, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': self.document?.querySelector('meta[name="csrf-token"]')?.content ?? '',
                },
                body: JSON.stringify({ account, change, kind, value, slugs: batch.map(({ slug }) => slug) }),
            })
            const { alert = null } = response.ok ? await response.json() : {}

            return { status: response.status, alert, retryAfter: Number(response.headers.get('Retry-After')) }
        } catch {
            return { status: null }
        }
    }
}
