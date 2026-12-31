export default class LibraryCopyStorage {
    static #databaseName = 'library-copies'
    static #storeName = 'copies'
    static #accountKey = 'libraryCopiesAccount'

    static #open() {
        return new Promise((resolve, reject) => {
            const request = indexedDB.open(this.#databaseName, 1)

            request.onupgradeneeded = () => request.result.createObjectStore(this.#storeName)
            request.onsuccess = () => resolve(request.result)
            request.onerror = () => reject(request.error)
        })
    }

    static async #perform(mode, work) {
        const database = await this.#open()

        try {
            return await new Promise((resolve, reject) => {
                const transaction = database.transaction(this.#storeName, mode)
                const request = work(transaction.objectStore(this.#storeName))

                transaction.oncomplete = () => resolve(request.result)
                transaction.onerror = () => reject(transaction.error)
                transaction.onabort = () => reject(transaction.error)
            })
        } finally {
            database.close()
        }
    }

    /**
     * The slug of the signed-in account.
     *
     * @returns {?string}
     */
    static get account() {
        return document.querySelector('[data-sidebar-script]')?.dataset.sidebarAccount ?? null
    }

    /**
     * Returns the saved copy of a library.
     *
     * @param {string} key
     * @returns {Promise<?Object>}
     */
    static async read(key) {
        try {
            return await this.#perform('readonly', (store) => store.get(key)) ?? null
        } catch (error) {
            console.error('Reading the saved library failed:', error)
            return null
        }
    }

    /**
     * Saves the copy of a library.
     *
     * @param {string} key
     * @param {Object} copy
     */
    static async write(key, copy) {
        try {
            localStorage.setItem(this.#accountKey, this.account)
            await this.#perform('readwrite', (store) => store.put(copy, key))
        } catch (error) {
            console.error('Saving the library failed:', error)
        }
    }

    /**
     * Deletes the copies another account left behind.
     */
    static forgetOtherAccounts() {
        const { account } = this
        const savedAccount = localStorage.getItem(this.#accountKey)

        if (account !== null && savedAccount !== null && savedAccount !== account) {
            localStorage.removeItem(this.#accountKey)
            indexedDB.deleteDatabase(this.#databaseName)
        }
    }
}
