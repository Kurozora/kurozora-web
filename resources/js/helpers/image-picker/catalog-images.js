/**
 * The catalog images of one type.
 */
export default class CatalogImages {
    /**
     * @param {string} url
     * @param {string} type
     * @param {string} collection
     */
    constructor(url, type, collection) {
        this.url = url
        this.type = type
        this.collection = collection
        this.query = ''
        this.images = []
        this.next = null
        this.isLoading = false
        this.hasLoaded = false
        this.hasFailed = false
        this.request = 0
    }

    /**
     * Loads the first images once.
     */
    open() {
        if (!this.hasLoaded && !this.isLoading) {
            this.search()
        }
    }

    /**
     * Loads the images matching the query.
     *
     * @returns {Promise<void>}
     */
    search() {
        const parameters = new URLSearchParams({ type: this.type, collection: this.collection, query: this.query.trim() })

        return this.load(`${this.url}?${parameters}`, true)
    }

    /**
     * Loads more images once the end of a list comes near.
     *
     * @param {HTMLElement} list
     */
    loadMore(list) {
        const isNearEnd = list.scrollHeight - list.scrollTop - list.clientHeight < list.clientHeight

        if (isNearEnd && this.next && !this.isLoading) {
            this.load(this.next, false)
        }
    }

    /**
     * Loads a page of images.
     *
     * @param {string} url
     * @param {boolean} isFirstPage
     * @returns {Promise<void>}
     */
    async load(url, isFirstPage) {
        const request = ++this.request

        this.isLoading = true
        this.hasFailed = false

        try {
            const response = await fetch(url, { headers: { Accept: 'application/json' } })

            if (!response.ok) {
                throw new Error(`The images could not be loaded (${response.status}).`)
            }

            const { images, next } = await response.json()

            if (request === this.request) {
                this.images = isFirstPage ? images : [...this.images, ...images]
                this.next = next
                this.hasLoaded = true
            }
        } catch {
            if (request === this.request) {
                this.images = isFirstPage ? [] : this.images
                this.hasFailed = true
            }
        } finally {
            if (request === this.request) {
                this.isLoading = false
            }
        }
    }
}
