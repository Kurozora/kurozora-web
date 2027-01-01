import LibraryDatabase from './LibraryDatabase'

export default class LibraryCopyStorage {
    static #storeName = 'copies'

    /**
     * The identifier of the signed-in account.
     *
     * @returns {string}
     */
    static get account() {
        return document.querySelector('[data-library-sync]')?.dataset.librarySync ?? ''
    }

    /**
     * Returns the saved copy of a library.
     *
     * @param {string} key
     * @returns {Promise<?Object>}
     */
    static async read(key) {
        try {
            return await LibraryDatabase.perform(this.#storeName, 'readonly', (store, resolve) => {
                const request = store.get([this.account, key])

                request.onsuccess = () => resolve(request.result)
            }) ?? null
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
            await LibraryDatabase.perform(this.#storeName, 'readwrite', (store) => store.put(copy, [this.account, key]))
        } catch (error) {
            console.error('Saving the library failed:', error)
        }
    }

    /**
     * Deletes the copies other accounts left behind.
     */
    static async forgetOthers() {
        const { account } = this

        try {
            await LibraryDatabase.perform(this.#storeName, 'readwrite', (store) => {
                const request = store.getAllKeys()

                request.onsuccess = () => {
                    for (const key of request.result.filter(([keyAccount]) => keyAccount !== account)) {
                        store.delete(key)
                    }
                }
            })
        } catch (error) {
            console.error('Deleting the saved libraries failed:', error)
        }
    }
}
