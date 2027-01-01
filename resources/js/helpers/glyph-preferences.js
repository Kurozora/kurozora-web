export default class GlyphPreferences {
    /**
     * The place of the preferences in the browser.
     *
     * @type {string}
     */
    static #key = '_x_glyph_preferences'

    /**
     * The place of the changes the server didn't get yet.
     *
     * @type {string}
     */
    static #unsentKey = '_x_glyph_preferences_unsent'

    /**
     * The address of the preferences on the server.
     *
     * @type {string}
     */
    static #url = '/feed/glyphs/preferences'

    /**
     * The preferences kept in the browser.
     *
     * @returns {Object}
     */
    static get saved() {
        return { favorites: [], effects: {}, ...GlyphPreferences.#read(GlyphPreferences.#key) }
    }

    /**
     * Takes over the preferences saved on other devices.
     */
    static async sync() {
        if (document.querySelector('meta[name="is-authenticated"]') === null) {
            return
        }

        await Promise.all(Object.values(GlyphPreferences.#unsent).map((change) => GlyphPreferences.#send(change)))

        const response = await fetch(GlyphPreferences.#url, { headers: { Accept: 'application/json' } }).catch(() => null)

        if (!response?.ok) {
            return
        }

        const { favorites, effects } = await response.json()

        // A change made in the meantime is newer than the answer.
        if (Object.keys(GlyphPreferences.#unsent).length === 0) {
            GlyphPreferences.#keep({
                favorites,
                effects: Object.fromEntries(effects.map(({ token, effect }) => [token, effect])),
            })
        }
    }

    /**
     * Adds a sticker or emoji to the favorites, or removes it.
     *
     * @param {string} token
     */
    static toggleFavorite(token) {
        const { favorites, effects } = GlyphPreferences.saved
        const isFavorite = !favorites.includes(token)

        GlyphPreferences.#keep({
            favorites: isFavorite ? [token, ...favorites] : favorites.filter((favorite) => favorite !== token),
            effects,
        })
        GlyphPreferences.#save({ token, isFavorite })
    }

    /**
     * Remembers the effect of a sticker for the next time.
     *
     * @param {string} token
     * @param {string} effect
     */
    static setEffect(token, effect) {
        const { favorites, effects } = GlyphPreferences.saved

        if (effect === 'original') {
            delete effects[token]
        } else {
            effects[token] = effect
        }

        GlyphPreferences.#keep({ favorites, effects })
        GlyphPreferences.#save({ token, effect })
    }

    /**
     * The changes the server didn't get yet, by token.
     *
     * @returns {Object}
     */
    static get #unsent() {
        return GlyphPreferences.#read(GlyphPreferences.#unsentKey) ?? {}
    }

    static #read(key) {
        try {
            return JSON.parse(localStorage.getItem(key))
        } catch {
            return null
        }
    }

    static #keep(preferences) {
        localStorage.setItem(GlyphPreferences.#key, JSON.stringify(preferences))
        window.dispatchEvent(new CustomEvent('glyph-preferences-changed', { detail: preferences }))
    }

    static #save(change) {
        const unsent = GlyphPreferences.#unsent
        const combined = { ...unsent[change.token], ...change }

        localStorage.setItem(GlyphPreferences.#unsentKey, JSON.stringify({ ...unsent, [change.token]: combined }))
        GlyphPreferences.#send(combined)
    }

    static async #send(change) {
        const response = await fetch(GlyphPreferences.#url, {
            method: 'POST',
            keepalive: true,
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
            },
            body: JSON.stringify(change),
        }).catch(() => null)

        if (!response?.ok) {
            console.warn('The sticker preference was not saved.', response?.status)
            return
        }

        const unsent = GlyphPreferences.#unsent

        if (JSON.stringify(unsent[change.token]) === JSON.stringify(change)) {
            delete unsent[change.token]
            localStorage.setItem(GlyphPreferences.#unsentKey, JSON.stringify(unsent))
        }
    }
}
