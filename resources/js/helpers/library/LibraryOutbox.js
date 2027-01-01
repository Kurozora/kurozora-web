import LibraryDatabase from './LibraryDatabase'

export default class LibraryOutbox {
    /**
     * The kinds of changes the server knows.
     *
     * @type {Object}
     */
    static changes = { status: 0, removal: 1, favorite: 2, reminder: 3, hidden: 4, rating: 5 }

    /**
     * The number of tries after which the server's refusal of a change is final.
     *
     * @type {number}
     */
    static maximumAttempts = 5

    /**
     * What a request revealed about its changes.
     *
     * @type {Object}
     */
    static #results = { delivered: 0, refused: 1, failed: 2, interrupted: 3, unreachable: 4, throttled: 5 }

    #address = '/me/library/changes'
    #storeName = 'operations'
    #batchSize = 500
    #timeout = 60000
    #throttleDelay = 60000
    #maximumDelay = 900000

    /**
     * The number of seconds between changes that can go in one request.
     *
     * @type {number}
     */
    #batchSpan = 10

    /**
     * The number of rounds in a row that ended early.
     *
     * @type {number}
     */
    #interruptedCount = 0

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
        const { status, removal } = LibraryOutbox.changes
        const wanted = new Set(slugs)

        await LibraryDatabase.perform(this.#storeName, 'readwrite', (store) => {
            const request = store.getAll()

            request.onsuccess = () => {
                const newest = new Map()

                for (const operation of request.result) {
                    if (operation.account !== account || operation.kind !== kind || !wanted.has(operation.slug)) {
                        continue
                    }

                    newest.set(operation.slug, operation)

                    if (change === status && operation.change === removal) {
                        store.delete(operation.id)
                    }
                }

                for (const slug of wanted) {
                    if (newest.get(slug)?.change === change) {
                        store.delete(newest.get(slug).id)
                    }

                    store.add({ account, change, kind, slug, value, time, attempts: 0, triedAt: 0 })
                }
            }
        })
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
     * Drops the changes to a library that wait to be sent.
     *
     * @param {string} account
     * @param {number} kind
     */
    async clear(account, kind) {
        await this.#remove((await this.waiting(account)).filter((operation) => operation.kind === kind))
    }

    /**
     * Returns the given changes that still wait to be sent.
     *
     * @param {Object[]} operations
     * @returns {Promise<Object[]>}
     */
    async #stillWaiting(operations) {
        const ids = new Set((await this.#operations()).map(({ id }) => id))

        return operations.filter(({ id }) => ids.has(id))
    }

    async #remove(operations) {
        await LibraryDatabase.perform(this.#storeName, 'readwrite', (store) => {
            for (const { id } of operations) {
                store.delete(id)
            }
        })
    }

    /**
     * Counts a failed try of changes and returns them with it.
     *
     * @param {Object[]} operations
     * @returns {Promise<Object[]>}
     */
    async #countAttempt(operations) {
        const triedAt = Date.now()
        const tried = operations.map((operation) => ({ ...operation, attempts: operation.attempts + 1, triedAt }))

        await LibraryDatabase.perform(this.#storeName, 'readwrite', (store) => {
            for (const operation of tried) {
                const request = store.getKey(operation.id)

                request.onsuccess = () => {
                    if (request.result !== undefined) {
                        store.put(operation)
                    }
                }
            }
        })

        return tried
    }

    // MARK: - Order
    #title({ kind, slug }) {
        return `${kind}.${slug}`
    }

    /**
     * Returns changes with the least tried ones first and those of a title in order.
     *
     * @param {Object[]} operations
     * @returns {Object[]}
     */
    #leastTriedFirst(operations) {
        const ranks = new Map()
        const ranked = operations.map((operation) => {
            const title = this.#title(operation)
            const rank = Math.max(operation.attempts, ranks.get(title) ?? 0)

            ranks.set(title, rank)

            return { rank, operation }
        })

        return ranked.sort((first, second) => first.rank - second.rank).map(({ operation }) => operation)
    }

    /**
     * Returns the time in milliseconds until a change may be tried again.
     *
     * @param {Object} operation
     * @returns {number}
     */
    #waitingTime({ attempts, triedAt }) {
        const elapsed = Date.now() - triedAt
        const interval = this.#interval(attempts)

        return attempts > 0 && elapsed >= 0 && elapsed < interval ? interval - elapsed : 0
    }

    #interval(attempts) {
        return Math.min(2 ** attempts * 1000, this.#maximumDelay)
    }

    /**
     * Returns the seconds since a change was made.
     *
     * @param {Object} operation
     * @returns {number}
     */
    #age({ time }) {
        return Math.max(0, Math.floor(Date.now() / 1000 - time))
    }

    /**
     * Whether two changes can go in one request together.
     *
     * @param {Object} first
     * @param {Object} second
     * @returns {boolean}
     */
    #canBatch(first, second) {
        return first.change !== LibraryOutbox.changes.rating
            && first.attempts === 0
            && Math.abs(second.time - first.time) < this.#batchSpan
            && ['change', 'kind', 'value', 'attempts'].every((field) => first[field] === second[field])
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
    async send(account, { isForced = false, onRefuse = null } = {}) {
        const outcome = { hasSent: false, hasRated: false, alerts: [] }

        if (this.#throttledUntil > Date.now() || (!isForced && this.#retryAt > Date.now())) {
            return outcome
        }

        let operations = await this.waiting(account)

        while (operations.length > 0 && await this.#sendAll(account, operations, outcome, { isForced, onRefuse })) {
            operations = await this.waiting(account)
        }

        return outcome
    }

    /**
     * Sends changes and returns whether every one of them was settled.
     *
     * @param {string} account
     * @param {Object[]} operations
     * @param {Object} outcome
     * @param {Object} options
     * @returns {Promise<boolean>}
     */
    async #sendAll(account, operations, outcome, { isForced, onRefuse }) {
        const { delivered, refused, interrupted, unreachable, throttled } = LibraryOutbox.#results
        const remaining = this.#leastTriedFirst(operations)
        const held = []
        const heldTitles = new Set()
        const hold = (operation) => {
            held.push(operation)
            heldTitles.add(this.#title(operation))
        }

        this.#retryAt = 0

        while (remaining.length > 0) {
            const [first] = remaining

            if (heldTitles.has(this.#title(first)) || (!isForced && this.#waitingTime(first) > 0)) {
                hold(remaining.shift())
                continue
            }

            const batch = await this.#stillWaiting(this.#takeBatch(remaining, heldTitles))

            if (batch.length === 0) {
                continue
            }

            const { result, alert, retryAfter } = await this.#post(account, batch)

            if (result === throttled) {
                this.#throttledUntil = Date.now() + (retryAfter * 1000 || this.#throttleDelay)
                return false
            }

            if (result === unreachable) {
                this.#pause()
                return false
            }

            if (result === interrupted) {
                await this.#countAttempt(batch)
                this.#pause()
                return false
            }

            if (result === delivered && !alert) {
                await this.#remove(batch)
                outcome.hasSent = true
                outcome.hasRated ||= first.change === LibraryOutbox.changes.rating
                continue
            }

            const isFinal = alert || (result === refused && batch.every(({ attempts }) => attempts + 1 >= LibraryOutbox.maximumAttempts))

            if (isFinal && onRefuse) {
                onRefuse(first.kind)
                await this.#remove(batch)
                outcome.alerts.push(...(alert ? [alert] : []))
            } else {
                (await this.#countAttempt(batch)).forEach(hold)
            }
        }

        this.#interruptedCount = 0

        if (held.length > 0) {
            this.#retryAt = Date.now() + Math.min(...held.filter(({ attempts }) => attempts > 0).map((operation) => this.#waitingTime(operation)))
        }

        return held.length === 0
    }

    /**
     * Takes the first changes that can go in one request together.
     *
     * @param {Object[]} operations
     * @param {Set<string>} heldTitles
     * @returns {Object[]}
     */
    #takeBatch(operations, heldTitles) {
        const batch = [operations.shift()]

        while (
            operations.length > 0
            && batch.length < this.#batchSize
            && this.#canBatch(batch[0], operations[0])
            && !heldTitles.has(this.#title(operations[0]))
        ) {
            batch.push(operations.shift())
        }

        return batch
    }

    /**
     * Holds the changes back after a round that ended early.
     */
    #pause() {
        this.#interruptedCount++
        this.#retryAt = Date.now() + this.#interval(this.#interruptedCount)
    }

    /**
     * Sends one request and returns what it revealed.
     *
     * @param {string} account
     * @param {Object[]} batch
     * @returns {Promise<Object>}
     */
    async #post(account, batch) {
        const { interrupted, unreachable } = LibraryOutbox.#results
        const [{ change, kind, value }] = batch

        try {
            const response = await fetch(this.#address, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': self.document?.querySelector('meta[name="csrf-token"]')?.content ?? '',
                },
                body: JSON.stringify({ account, change, kind, value, slugs: batch.map(({ slug }) => slug), age: this.#age(batch[0]) }),
                signal: AbortSignal.timeout(this.#timeout),
            })
            const isAnswer = response.headers.get('Content-Type')?.includes('json') === true
            const { alert = null } = response.ok && isAnswer ? await response.json() : {}

            return { result: this.#result(response.status, isAnswer), alert, retryAfter: Number(response.headers.get('Retry-After')) }
        } catch (error) {
            return { result: error.name === 'TimeoutError' ? interrupted : unreachable }
        }
    }

    /**
     * Returns what an answer revealed.
     *
     * @param {number} status
     * @param {boolean} isAnswer
     * @returns {number}
     */
    #result(status, isAnswer) {
        const { delivered, refused, failed, interrupted, unreachable, throttled } = LibraryOutbox.#results

        if (status === 429) {
            return throttled
        }

        if ([401, 409, 419].includes(status)) {
            return unreachable
        }

        if (status > 501) {
            return interrupted
        }

        if (!isAnswer || status >= 500 || [408, 423, 425].includes(status)) {
            return failed
        }

        return status < 300 ? delivered : refused
    }
}
