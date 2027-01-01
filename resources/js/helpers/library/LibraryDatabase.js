export default class LibraryDatabase {
    static #name = 'library-copies'
    static #version = 2

    static #open() {
        return new Promise((resolve, reject) => {
            const request = indexedDB.open(this.#name, this.#version)

            request.onupgradeneeded = () => this.#createStores(request.result)
            request.onsuccess = () => resolve(request.result)
            request.onerror = () => reject(request.error)
        })
    }

    static #createStores(database) {
        for (const name of [...database.objectStoreNames]) {
            database.deleteObjectStore(name)
        }

        database.createObjectStore('copies')
        database.createObjectStore('operations', { keyPath: 'id', autoIncrement: true })
    }

    /**
     * Runs work on a store and returns what the work hands over.
     *
     * @param {string} storeName
     * @param {string} mode
     * @param {Function} work
     * @returns {Promise<*>}
     */
    static async perform(storeName, mode, work) {
        const database = await this.#open()

        try {
            return await new Promise((resolve, reject) => {
                const transaction = database.transaction(storeName, mode)
                let result

                transaction.oncomplete = () => resolve(result)
                transaction.onerror = () => reject(transaction.error)
                transaction.onabort = () => reject(transaction.error)
                work(transaction.objectStore(storeName), (value) => {
                    result = value
                })
            })
        } finally {
            database.close()
        }
    }
}
