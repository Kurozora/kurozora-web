export default class EmojiNames {
    /**
     * The emoji with their names and the other words they're found by.
     *
     * @type {{character: string, name: string, words: string[]}[]}
     */
    static #emoji = []

    /**
     * The download of the names.
     *
     * @type {?Promise<void>}
     */
    static #download = null

    /**
     * The pattern of a single emoji, without symbols drawn as text.
     *
     * @type {RegExp}
     */
    static pattern = /\p{Regional_Indicator}{2}|[0-9#*]\uFE0F?\u20E3|(?:\p{Extended_Pictographic}(?:\uFE0F|\p{Emoji_Modifier})|\p{Emoji_Presentation})[\u{E0020}-\u{E007F}]*(?:\u200D\p{Extended_Pictographic}\uFE0F?\p{Emoji_Modifier}?)*/gu

    /**
     * Whether the names are there.
     *
     * @returns {boolean}
     */
    static get isLoaded() {
        return EmojiNames.#emoji.length > 0
    }

    /**
     * Downloads the names the first time they're needed.
     *
     * @returns {Promise<void>}
     */
    static load() {
        EmojiNames.#download ??= import('../data/emoji-names.json')
            .then(({ default: rows }) => {
                EmojiNames.#emoji = rows.map(([character, name, words]) => ({ character, name, words: words.split(' ') }))
            })
            .catch((error) => {
                EmojiNames.#download = null
                console.warn('The names of the emoji were not loaded.', error)
            })

        return EmojiNames.#download
    }

    /**
     * The emoji with the given name.
     *
     * @param {string} name
     *
     * @returns {?string}
     */
    static characterFor(name) {
        const wanted = name.toLowerCase()

        return EmojiNames.#emoji.find((emoji) => emoji.name === wanted)?.character ?? null
    }

    /**
     * The name of the given emoji, in any skin tone.
     *
     * @param {string} character
     *
     * @returns {?string}
     */
    static nameFor(character) {
        const plain = (text) => text.replace(/\uFE0F|\p{Emoji_Modifier}/gu, '')
        const wanted = plain(character)

        return EmojiNames.#emoji.find((emoji) => plain(emoji.character) === wanted)?.name ?? null
    }

    /**
     * Finds emoji, those whose name starts with the text first.
     *
     * @param {string} text
     * @param {number} limit
     *
     * @returns {{character: string, name: string}[]}
     */
    static search(text, limit) {
        return EmojiNames.rank(EmojiNames.#emoji, text, ({ name }) => name, ({ words }) => words).slice(0, limit)
    }

    /**
     * Sorts the items that match a text by how well they match.
     *
     * @param {Object[]} items
     * @param {string} text
     * @param {(item: Object) => string} nameOf
     * @param {(item: Object) => string[]} wordsOf
     *
     * @returns {Object[]}
     */
    static rank(items, text, nameOf, wordsOf) {
        const query = text.trim().toLowerCase().replace(/[\s_]+/g, '_')

        if (query === '') {
            return []
        }

        const score = (item) => {
            const name = nameOf(item).toLowerCase()

            if (name === query) {
                return 0
            }

            if (name.startsWith(query)) {
                return 1
            }

            if (name.includes(query)) {
                return 2
            }

            return wordsOf(item).some((word) => word.toLowerCase().startsWith(query)) ? 3 : 4
        }

        return items
            .map((item) => ({ item, score: score(item) }))
            .filter(({ score }) => score < 4)
            .sort((first, second) => first.score - second.score)
            .map(({ item }) => item)
    }
}
