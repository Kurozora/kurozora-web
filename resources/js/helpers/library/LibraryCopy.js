import LibraryCopyStorage from './LibraryCopyStorage'

export default class LibraryCopy {
    static #copies = new Map()

    #address
    #key
    #language = document.documentElement.lang
    #lifetime = 86400000
    #refreshInterval = 30000
    #collator = new Intl.Collator('en', { numeric: true, sensitivity: 'base' })
    #orderFields = {
        rank_total: 'rank',
        title: 'title',
        started_at: 'start',
        published_at: 'start',
        ended_at: 'end',
        duration: 'duration',
        view_count: 'views',
        edition_count: 'editions',
        added_at: 'added',
        updated_at: 'updated',
        rating_average: 'average',
        my_rating: 'rating',
    }

    /**
     * The values of every title by field.
     *
     * @type {?Object}
     */
    #columns = null

    /**
     * The place of each title in the columns by slug.
     *
     * @type {Map}
     */
    #positions = new Map()

    /**
     * The sorted titles of each status by order.
     *
     * @type {Map}
     */
    #arrangements = new Map()

    /**
     * The number of changes made on this page.
     *
     * @type {number}
     */
    #changeCount = 0

    /**
     * The time the whole library was last loaded.
     *
     * @type {number}
     */
    #loadedAt = 0

    /**
     * The time changes were last asked for.
     *
     * @type {number}
     */
    #refreshedAt = 0

    /**
     * The server's time of the last answer.
     *
     * @type {number}
     */
    syncedAt = 0

    /**
     * The addresses the images follow.
     *
     * @type {Object}
     */
    images = {}

    /**
     * Creates a copy that the browser saves under a key.
     *
     * @param {?string} address
     * @param {?string} key
     */
    constructor(address, key = null) {
        this.#address = address
        this.#key = key
    }

    /**
     * Returns the copy of the library at an address.
     *
     * @param {string} address
     * @returns {LibraryCopy}
     */
    static at(address) {
        const key = [LibraryCopyStorage.account, document.documentElement.lang, address].join('|')

        if (!LibraryCopy.#copies.has(key)) {
            LibraryCopy.#copies.set(key, new this(address))
        }

        return LibraryCopy.#copies.get(key)
    }

    get isLoaded() {
        return this.#columns !== null
    }

    /**
     * Whether the whole library should be loaded again.
     *
     * @returns {boolean}
     */
    get isExpired() {
        return !this.isLoaded || Date.now() - this.#loadedAt > this.#lifetime
    }

    get total() {
        return this.#positions.size
    }

    get slugs() {
        return [...this.#positions.keys()]
    }

    has(slug) {
        return this.#positions.has(slug)
    }

    // MARK: - Saving
    /**
     * Reads the copy the browser saved and returns the slugs of the changed titles.
     *
     * @param {boolean} isForced
     * @returns {Promise<Set>}
     */
    async restore(isForced = false) {
        const changed = new Set()

        if (this.#key === null || (this.isLoaded && !isForced)) {
            return changed
        }

        const saved = await LibraryCopyStorage.read(this.#key)

        if (saved?.language === this.#language && (!this.isLoaded || isForced)) {
            this.replace(saved.columns, changed)
            this.syncedAt = saved.syncedAt
            this.#loadedAt = saved.loadedAt
            this.images = saved.images
        }

        return changed
    }

    /**
     * Saves the copy in the browser.
     */
    async save() {
        if (this.#key !== null && this.isLoaded) {
            await LibraryCopyStorage.write(this.#key, {
                language: this.#language,
                syncedAt: this.syncedAt,
                loadedAt: this.#loadedAt,
                images: this.images,
                columns: this.#columns,
            })
        }
    }

    // MARK: - Loading
    /**
     * Asks the server for changes and returns the slugs of the changed titles.
     *
     * @param {boolean} isForced
     * @returns {Promise<?Set>}
     */
    async refresh(isForced = false) {
        if (!isForced && this.isLoaded && Date.now() - this.#refreshedAt < this.#refreshInterval) {
            return null
        }

        this.#refreshedAt = Date.now()

        const changeCount = this.#changeCount
        const changed = new Set()

        if (!isForced && !this.isExpired) {
            const changes = await this.#fetch({ since: this.syncedAt })

            if (this.#changeCount !== changeCount) {
                return null
            }

            this.merge(changes.titles, changed)

            if (changes.parts === 1 && changes.total === this.total) {
                this.finish(changes)
                return changed
            }
        }

        return new Set([...changed, ...await this.load()])
    }

    /**
     * Loads the whole library and returns the slugs of the changed titles.
     *
     * @param {?Function} onProgress
     * @returns {Promise<Set>}
     */
    async load(onProgress = null) {
        const changed = new Set()
        const library = await this.#fetchEverything(onProgress)

        this.replace(library.titles, changed)
        this.finish(library, true)

        return changed
    }

    async #fetchEverything(onProgress) {
        const fetchPart = async (part) => {
            const answer = await this.#fetch({ part })

            onProgress?.(answer.titles.slug?.length ?? 0)

            return answer
        }
        const first = await fetchPart(1)
        const others = await Promise.all(Array.from({ length: Math.max(0, first.parts - 1) }, (_, index) => fetchPart(index + 2)))

        for (const { titles } of others) {
            for (const [field, values] of Object.entries(titles)) {
                first.titles[field].push(...values)
            }
        }

        return first
    }

    async #fetch(parameters) {
        const response = await fetch(`${this.#address}?${new URLSearchParams(parameters)}`)

        if (!response.ok) {
            throw new Error(`Loading the library failed: ${response.status}`)
        }

        return response.json()
    }

    /**
     * Takes over what an answer of the server says about all titles.
     *
     * @param {Object} answer
     * @param {boolean} isComplete
     */
    finish({ syncedAt, images }, isComplete = false) {
        this.syncedAt = syncedAt
        this.images = images

        if (isComplete) {
            this.#loadedAt = Date.now()
        }
    }

    /**
     * Takes over a whole library.
     *
     * @param {Object} columns
     * @param {Set} changed
     */
    replace(columns, changed) {
        const previous = this.#columns
        const previousPositions = this.#positions

        this.#columns = { slug: [], status: [], ...columns }
        this.#renderPositions()

        for (const [slug, position] of this.#positions) {
            const previousPosition = previousPositions.get(slug)

            if (previousPosition === undefined || this.#differs(previous, previousPosition, columns, position)) {
                changed.add(slug)
            }
        }
    }

    /**
     * Adds titles or takes over their new values.
     *
     * @param {Object} columns
     * @param {Set} changed
     */
    merge(columns, changed) {
        this.#columns ??= { slug: [], status: [] }
        this.#arrangements.clear()

        for (const [index, slug] of (columns.slug ?? []).entries()) {
            const isNew = !this.#positions.has(slug)
            const position = isNew ? this.#positions.size : this.#positions.get(slug)

            if (isNew || this.#differs(this.#columns, position, columns, index)) {
                changed.add(slug)
            }

            this.#positions.set(slug, position)

            for (const [field, values] of Object.entries(columns)) {
                (this.#columns[field] ??= [])[position] = values[index]
            }
        }
    }

    /**
     * Whether two versions of a title are drawn differently.
     *
     * @param {Object} columns
     * @param {number} position
     * @param {Object} otherColumns
     * @param {number} otherPosition
     * @returns {boolean}
     */
    #differs(columns, position, otherColumns, otherPosition) {
        return Object.keys(otherColumns).some((field) => {
            const value = columns[field]?.[position]
            const otherValue = otherColumns[field][otherPosition]

            return field !== 'updated' && value !== otherValue && JSON.stringify(value) !== JSON.stringify(otherValue)
        })
    }

    #renderPositions() {
        this.#positions = new Map(this.#columns.slug.map((slug, position) => [slug, position]))
        this.#arrangements.clear()
    }

    // MARK: - Titles
    /**
     * Returns the values of a title.
     *
     * @param {string} slug
     * @returns {?Object}
     */
    title(slug) {
        const position = this.#positions.get(slug)

        if (position === undefined) {
            return null
        }

        return Object.fromEntries(Object.entries(this.#columns).map(([field, values]) => [field, values[position]]))
    }

    /**
     * Returns one value of a title.
     *
     * @param {string} slug
     * @param {string} field
     * @returns {*}
     */
    value(slug, field) {
        return this.#columns?.[field]?.[this.#positions.get(slug)]
    }

    /**
     * Returns the number of titles in a status, or in the whole library.
     *
     * @param {?number} status
     * @returns {number}
     */
    count(status) {
        return status === null ? this.total : this.#columns.status.filter((value) => value === status).length
    }

    /**
     * Returns the number of titles of each type in a status, or in the whole library.
     *
     * @param {?number} status
     * @returns {Map}
     */
    typeCounts(status) {
        const { status: statuses, type: types = [] } = this.#columns
        const counts = new Map()

        for (const [position, type] of types.entries()) {
            if (status === null || statuses[position] === status) {
                counts.set(type, (counts.get(type) ?? 0) + 1)
            }
        }

        return counts
    }

    /**
     * Returns the slugs of each status in the given order.
     *
     * @param {string} order
     * @param {?Set} matches
     * @returns {Map}
     */
    arrange(order, matches) {
        const arrangement = this.#arrangements.get(order)

        if (arrangement?.matches === matches) {
            return arrangement.sections
        }

        const sections = this.#sort(order, matches)

        this.#arrangements.set(order, { matches, sections })

        return sections
    }

    #sort(order, matches) {
        const { slug: slugs, status: statuses } = this.#columns
        const [name, direction] = order.split(':')
        const values = this.#columns[this.#orderField(name)] ?? []
        const isText = name === 'title'
        const sign = direction === 'desc' ? -1 : 1
        const isMissing = (value) => value === null || value === undefined || value === '' || value === 0
        const sections = new Map()
        const positions = slugs.map((_, position) => position)
            .filter((position) => matches === null || matches.has(slugs[position]))
            .sort((first, second) => {
                const value = values[first]
                const otherValue = values[second]

                if (isMissing(value) || isMissing(otherValue)) {
                    return Number(isMissing(value)) - Number(isMissing(otherValue))
                }

                return sign * (isText ? this.#collator.compare(value, otherValue) : Number(value > otherValue) - Number(value < otherValue))
            })

        for (const position of positions) {
            const status = statuses[position]

            if (!sections.has(status)) {
                sections.set(status, [])
            }

            sections.get(status).push(slugs[position])
        }

        return sections
    }

    #orderField(name) {
        return name === 'my_rating' && this.#columns.viewerRating ? 'viewerRating' : this.#orderFields[name]
    }

    // MARK: - Changes
    /**
     * Changes values of titles.
     *
     * @param {string[]} slugs
     * @param {Object} values
     */
    update(slugs, values) {
        this.#changeCount++
        this.#arrangements.clear()

        for (const position of slugs.map((slug) => this.#positions.get(slug))) {
            if (position === undefined) {
                continue
            }

            for (const [field, value] of Object.entries(values)) {
                (this.#columns[field] ??= [])[position] = value
            }
        }
    }

    /**
     * Takes titles out of the library.
     *
     * @param {string[]} slugs
     */
    remove(slugs) {
        this.#changeCount++

        const removed = new Set(slugs.filter((slug) => this.has(slug)).map((slug) => this.#positions.get(slug)))

        if (removed.size === 0) {
            return
        }

        for (const [field, values] of Object.entries(this.#columns)) {
            this.#columns[field] = values.filter((_, position) => !removed.has(position))
        }

        this.#renderPositions()
    }
}
