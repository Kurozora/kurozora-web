export default class LibraryOfflineStore {
    /**
     * The header of requests whose answer only this store keeps.
     *
     * @type {string}
     */
    static storingHeader = 'X-Library-Offline'

    /**
     * The header with the view mode of a library page.
     *
     * @type {string}
     */
    static viewModeHeader = 'X-Library-View'

    static #pagesName = 'library-offline'
    static #artworkName = 'library-artwork'
    static #placeAddress = '/library'
    static #homeAddress = '/'
    static #hashedDirectory = '/build/assets/'
    static #parallelDownloads = 4
    static #assetPattern = /(?:(?:href|src)="|url\('?)([^"'#?)]*\/(?:build\/assets|images)\/[^"'#?)]+)/g

    static #pages() {
        return caches.open(this.#pagesName)
    }

    static #artwork() {
        return caches.open(this.#artworkName)
    }

    /**
     * Runs work on items with a few of them at a time.
     *
     * @param {Iterable} items
     * @param {Function} work
     */
    static async #each(items, work) {
        const waiting = [...items]
        const workers = Array.from({ length: this.#parallelDownloads }, async () => {
            while (waiting.length > 0) {
                await work(waiting.shift())
            }
        })

        await Promise.all(workers)
    }

    // MARK: - Pages
    static #pageKey(address, viewMode) {
        return viewMode === null ? address : `${address}?view=${viewMode}`
    }

    static #download(address, headers = {}) {
        return fetch(address, { headers: { [this.storingHeader]: '1', ...headers } })
    }

    /**
     * Keeps pages of an account with everything they need and drops all others.
     *
     * @param {Object[]} pages
     * @param {string} account
     */
    static async storePages(pages, account) {
        const cache = await this.#pages()
        const kept = new Set([this.#placeAddress])
        const stored = new Set()

        for (const { address, viewMode = null } of pages) {
            const response = await this.#download(address, viewMode === null ? {} : { [this.viewModeHeader]: viewMode })

            if (!response.ok || response.redirected) {
                throw new Error(`Storing ${address} failed: ${response.status}`)
            }

            const html = (await response.text()).replace('data-library-pages', 'data-library-pages data-is-stored')

            if (!html.includes(`data-library-sync="${account}"`)) {
                throw new Error(`Storing ${address} failed: another account is signed in`)
            }

            const assets = this.#assets(html).filter((asset) => !stored.has(asset))
            const key = this.#pageKey(address, viewMode)

            await this.#each(assets, (asset) => this.#storeAsset(cache, asset))
            await cache.put(key, new Response(html, { headers: { 'Content-Type': 'text/html; charset=utf-8' } }))
            kept.add(key)

            for (const asset of assets) {
                kept.add(asset)
                stored.add(asset)
            }
        }

        for (const request of await cache.keys()) {
            const { pathname, search } = new URL(request.url)

            if (!kept.has(pathname + search)) {
                await cache.delete(request)
            }
        }
    }

    static #assets(html) {
        const addresses = [...html.matchAll(this.#assetPattern)].map(([, address]) => new URL(address, self.location.origin))

        return [...new Set(addresses.filter(({ origin }) => origin === self.location.origin).map(({ pathname }) => pathname))]
    }

    static async #storeAsset(cache, asset) {
        if (asset.startsWith(this.#hashedDirectory) && await cache.match(asset)) {
            return
        }

        const response = await this.#download(asset)

        if (response.ok) {
            await cache.put(asset, response)
        }
    }

    /**
     * Keeps which library was open last and the view mode of each library.
     *
     * @param {Object} place
     */
    static async storePlace(place) {
        const cache = await this.#pages()

        await cache.put(this.#placeAddress, Response.json(place))
    }

    static async #place(cache) {
        const response = await cache.match(this.#placeAddress)

        return response ? response.json() : { address: null, viewModes: {} }
    }

    /**
     * Returns the stored answer to a request for a page or something a page needs.
     *
     * @param {Request} request
     * @returns {Promise<?Response>}
     */
    static async page(request) {
        const cache = await this.#pages()
        const { pathname } = new URL(request.url)

        if (pathname.startsWith(this.#hashedDirectory)) {
            return await cache.match(pathname) ?? null
        }

        const { address, viewModes } = await this.#place(cache)

        if (pathname === this.#placeAddress || (pathname === this.#homeAddress && request.mode === 'navigate')) {
            return address === null ? null : Response.redirect(address)
        }

        const viewMode = request.headers.get(this.viewModeHeader) ?? viewModes[pathname] ?? null

        return await cache.match(this.#pageKey(pathname, viewMode)) ?? await cache.match(pathname, { ignoreSearch: true }) ?? null
    }

    /**
     * Returns the paths that open without a connection.
     *
     * @returns {Promise<Set>}
     */
    static async paths() {
        const names = (await caches.keys()).filter((name) => name !== this.#artworkName)
        const requests = await Promise.all(names.map(async (name) => (await caches.open(name)).keys()))

        return new Set(requests.flat().map(({ url }) => new URL(url).pathname))
    }

    // MARK: - Artwork
    static #artworkKey(address) {
        const { origin, pathname, searchParams } = new URL(address)

        return `${origin}/${pathname.split('/')[1]}/?v=${searchParams.get('v')}`
    }

    /**
     * Keeps images and drops the ones that aren't listed.
     *
     * @param {string[]} addresses
     */
    static async storeArtwork(addresses) {
        const cache = await this.#artwork()
        const missing = new Map(addresses.map((address) => [this.#artworkKey(address), address]))
        const wanted = new Set(missing.keys())

        for (const request of await cache.keys()) {
            if (wanted.has(request.url)) {
                missing.delete(request.url)
            } else {
                await cache.delete(request)
            }
        }

        await this.#each(missing, async ([key, address]) => {
            const response = await fetch(address)

            if (response.ok) {
                await cache.put(key, response)
            }
        })
    }

    /**
     * Returns the stored image of any size.
     *
     * @param {Request} request
     * @returns {Promise<?Response>}
     */
    static async image(request) {
        const cache = await this.#artwork()

        return await cache.match(this.#artworkKey(request.url), { ignoreVary: true }) ?? null
    }

    // MARK: - Clearing
    /**
     * Drops every page and image of the account.
     */
    static async clear() {
        for (const name of await caches.keys()) {
            if (!name.includes('precache')) {
                await caches.delete(name)
            }
        }
    }
}
