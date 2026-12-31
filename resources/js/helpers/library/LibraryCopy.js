import LibraryCopyStorage from './LibraryCopyStorage'

export default class LibraryCopy {
    static #copies = new Map()

    #address
    #isSaved
    #language = document.documentElement.lang
    #lifetime = 86400000
    #refreshInterval = 30000
    #saveDelay = 100
    #saveTimer = null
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
     * The number of changes made on this page.
     *
     * @type {number}
     */
    #changeCount = 0

    /**
     * The server's time of the last answer.
     *
     * @type {number}
     */
    #syncedAt = 0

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
     * The addresses the images follow.
     *
     * @type {Object}
     */
    images = {}

    constructor(address, isSaved) {
        this.#address = address
        this.#isSaved = isSaved
    }

    /**
     * Returns the copy of the library at an address.
     *
     * @param {string} address
     * @param {boolean} isSaved
     * @returns {LibraryCopy}
     */
    static at(address, isSaved) {
        const key = [LibraryCopyStorage.account, document.documentElement.lang, address].join('|')

        if (!this.#copies.has(key)) {
            this.#copies.set(key, new LibraryCopy(address, isSaved))
        }

        return this.#copies.get(key)
    }

    get isLoaded() {
        return this.#columns !== null
    }

    get total() {
        return this.#positions.size
    }

    // MARK: - Loading
    /**
     * Reads the copy the browser saved.
     */
    async restore() {
        if (this.isLoaded || !this.#isSaved) {
            return
        }

        const saved = await LibraryCopyStorage.read(this.#address)

        if (saved?.language === this.#language && !this.isLoaded) {
            this.#columns = saved.columns
            this.#syncedAt = saved.syncedAt
            this.#loadedAt = saved.loadedAt
            this.images = saved.images
            this.#renderPositions()
        }
    }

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
        const isStale = isForced || !this.isLoaded || Date.now() - this.#loadedAt > this.#lifetime
        const changed = new Set()

        if (!isStale) {
            const changes = await this.#fetch({ since: this.#syncedAt })

            if (this.#changeCount !== changeCount) {
                return null
            }

            this.#merge(changes.titles, changed)

            if (changes.parts === 1 && changes.total === this.total) {
                this.#finish(changes)
                return changed
            }
        }

        const library = await this.#fetchEverything()

        if (this.isLoaded && !isForced && this.#changeCount !== changeCount) {
            return null
        }

        this.#replace(library.titles, changed)
        this.#loadedAt = Date.now()
        this.#finish(library)

        return changed
    }

    async #fetchEverything() {
        const first = await this.#fetch({ part: 1 })
        const others = await Promise.all(
            Array.from({ length: Math.max(0, first.parts - 1) }, (_, index) => this.#fetch({ part: index + 2 })),
        )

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

    #finish({ syncedAt, images }) {
        this.#syncedAt = syncedAt
        this.images = images
        this.#save()
    }

    #replace(columns, changed) {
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

    #merge(columns, changed) {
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
    }

    #save() {
        if (!this.#isSaved || !this.isLoaded) {
            return
        }

        clearTimeout(this.#saveTimer)
        this.#saveTimer = setTimeout(() => LibraryCopyStorage.write(this.#address, {
            language: this.#language,
            syncedAt: this.#syncedAt,
            loadedAt: this.#loadedAt,
            images: this.images,
            columns: this.#columns,
        }), this.#saveDelay)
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
     * Returns the slugs of each status in the given order.
     *
     * @param {string} order
     * @param {?Set} matches
     * @returns {Map}
     */
    arrange(order, matches) {
        const { slug: slugs, status: statuses } = this.#columns
        const [name, direction] = order.split(':')
        const values = this.#columns[this.#orderField(name)]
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

        for (const position of slugs.map((slug) => this.#positions.get(slug))) {
            if (position === undefined) {
                continue
            }

            for (const [field, value] of Object.entries(values)) {
                this.#columns[field][position] = value
            }
        }

        this.#save()
    }

    /**
     * Takes titles out of the library.
     *
     * @param {string[]} slugs
     */
    remove(slugs) {
        this.#changeCount++

        if (!this.isLoaded) {
            return
        }

        const removed = new Set(slugs.map((slug) => this.#positions.get(slug)))

        for (const [field, values] of Object.entries(this.#columns)) {
            this.#columns[field] = values.filter((_, position) => !removed.has(position))
        }

        this.#renderPositions()
        this.#save()
    }
}
