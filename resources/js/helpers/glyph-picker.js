import EmojiNames from './emoji-names'
import GlyphPreferences from './glyph-preferences'
import Glyphs from './glyphs'

export default class GlyphPicker {
    /**
     * The width and height of the panel on large screens, in pixels.
     *
     * @type {number}
     */
    static size = 384

    /**
     * The distance the panel keeps from its button and the edges, in pixels.
     *
     * @type {number}
     */
    static margin = 8

    /**
     * The time a sticker is held before its preview opens, in milliseconds.
     *
     * @type {number}
     */
    static holdDuration = 400

    /**
     * The download of the preferences.
     *
     * @type {?Promise<void>}
     */
    static #sync = null

    /**
     * Takes over the favorites and effects of the user's other devices.
     */
    static sync() {
        GlyphPicker.#sync ??= GlyphPreferences.sync()
    }

    /**
     * Adds the picker to an Alpine component, whose own properties win.
     *
     * @param {Object} component
     * @param {{stickers: ?Object[], emoji: ?Object[]}} glyphs
     *
     * @returns {Object}
     */
    static extend(component, { stickers, emoji }) {
        const picker = {
            pickerOpen: false,
            pickerStyle: {},
            pickerButtonEl: null,
            activeTab: 'stickers',
            stickerQuery: '',
            emojiQuery: '',
            ...GlyphPicker.#sort({ stickers, emoji }),
            hoveredSticker: null,
            hoveredEmoji: null,
            hasEmojiNames: EmojiNames.isLoaded,
            glyphPreferences: GlyphPreferences.saved,
            firstGlyphs: [],
            attachesStickers: false,
            previewedSticker: null,
            previewsSticker: false,
            stickerPreviewSource: null,
            stickerHoldTimer: null,
            didHoldSticker: false,
            typedGlyph: null,
            glyphSuggestions: [],
            activeSuggestion: 0,

            get glyphMap() {
                return Object.fromEntries([...this.stickers, ...this.customEmoji].map((glyph) => [glyph.token, glyph]))
            },

            /**
             * Shows the glyphs of another account.
             *
             * @param {Object} glyphs
             */
            useGlyphs(glyphs) {
                Object.assign(this, GlyphPicker.#sort(glyphs))
            },

            displayUrl(glyph) {
                return Glyphs.source(glyph)
            },

            get filteredLockedStickers() {
                return GlyphPicker.#search(this.lockedStickers, this.stickerQuery)
            },

            get filteredLockedEmoji() {
                return GlyphPicker.#search(this.lockedEmoji, this.emojiQuery)
            },

            get filteredStickers() {
                const found = GlyphPicker.#search(this.stickers, this.stickerQuery)
                const placeOf = ({ token }) => this.firstGlyphs.includes(token) ? this.firstGlyphs.indexOf(token) : this.firstGlyphs.length

                return found.toSorted((first, second) => placeOf(first) - placeOf(second))
            },

            get filteredCustomEmoji() {
                return GlyphPicker.#search(this.customEmoji, this.emojiQuery)
            },

            /**
             * The favorite emoji, hidden while searching.
             *
             * @returns {Object[]}
             */
            get favoriteEmoji() {
                if (this.emojiQuery.trim() !== '') {
                    return []
                }

                const names = this.hasEmojiNames

                return this.firstGlyphs
                    .filter((token) => !this.stickers.some((sticker) => sticker.token === token))
                    .map((token) => this.customEmoji.find((item) => item.token === token) ?? [token, (names && EmojiNames.nameFor(token)) || token])
                    .filter((item) => !Array.isArray(item) || !/^[\w-]+$/.test(item[0]))
            },

            get stickerRows() {
                const rows = []

                for (let index = 0; index < this.filteredStickers.length; index += 3) {
                    rows.push(this.filteredStickers.slice(index, index + 3))
                }

                return rows
            },

            get filteredEmojiGroups() {
                const query = this.emojiQuery.trim().toLowerCase()

                if (query === '') {
                    return window.emojiCategories
                }

                if (this.hasEmojiNames) {
                    const found = EmojiNames.search(query, 200)

                    return found.length === 0 ? [] : [{ category: '', emoji: found.map(({ character, name }) => [character, name]) }]
                }

                return window.emojiCategories
                    .map((group) => ({
                        category: group.category,
                        emoji: group.emoji.filter((item) => item[1].toLowerCase().includes(query)),
                    }))
                    .filter((group) => group.emoji.length > 0)
            },

            get glyphPreview() {
                if (this.activeTab === 'stickers') {
                    const sticker = this.hoveredSticker ?? this.filteredStickers[0]

                    return sticker ? { image: this.displayUrl(sticker), text: `:${sticker.token}:` } : null
                }

                if (this.activeTab !== 'emoji') {
                    return null
                }

                const hovered = this.hoveredEmoji ?? this.filteredCustomEmoji[0] ?? this.filteredEmojiGroups[0]?.emoji[0]

                if (!hovered) {
                    return null
                }

                return Array.isArray(hovered)
                    ? { char: hovered[0], text: `:${(this.hasEmojiNames && EmojiNames.nameFor(hovered[0])) || hovered[1].replace(/ /g, '_')}:` }
                    : { image: this.displayUrl(hovered), text: `:${hovered.token}:` }
            },

            togglePicker(tab, buttonEl) {
                if (this.pickerOpen && this.activeTab === tab) {
                    this.closePicker()
                } else {
                    this.openPicker(tab, buttonEl)
                }
            },

            openPicker(tab, buttonEl) {
                this.activeTab = tab
                this.pickerOpen = true
                this.pickerButtonEl = buttonEl
                this.previewsSticker = false
                this.firstGlyphs = this.glyphPreferences.favorites
                this.loadEmojiNames()
                this.$nextTick(() => this.positionPicker())
            },

            closePicker() {
                this.pickerOpen = false
            },

            switchTab(tab) {
                this.activeTab = tab
            },

            loadEmojiNames() {
                return EmojiNames.load().then(() => {
                    this.hasEmojiNames = EmojiNames.isLoaded
                })
            },

            // MARK: - Effects
            get stickerEffects() {
                return this.attachesStickers ? Glyphs.effects : Glyphs.inlineEffects
            },

            /**
             * The effect a sticker was last given.
             *
             * @param {?Object} sticker
             *
             * @returns {string}
             */
            effectOf(sticker) {
                const effect = this.glyphPreferences.effects[sticker?.token]

                return this.stickerEffects.includes(effect) ? effect : 'original'
            },

            setStickerEffect(effect) {
                GlyphPreferences.setEffect(this.previewedSticker.token, effect)
            },

            fitsInText(sticker) {
                return Glyphs.inlineEffects.includes(this.effectOf(sticker))
            },

            isFavoriteGlyph(token) {
                return this.glyphPreferences.favorites.includes(token)
            },

            toggleFavoriteGlyph(token) {
                GlyphPreferences.toggleFavorite(token)
            },

            // MARK: - Sticker preview
            startHoldingSticker(sticker, event) {
                this.stopHoldingSticker()
                this.didHoldSticker = false

                if (event.button === 0) {
                    this.stickerHoldTimer = setTimeout(() => {
                        this.didHoldSticker = true
                        this.previewSticker(sticker)
                    }, GlyphPicker.holdDuration)
                }
            },

            stopHoldingSticker() {
                clearTimeout(this.stickerHoldTimer)
            },

            onStickerClick(sticker) {
                if (this.didHoldSticker) {
                    this.didHoldSticker = false
                } else {
                    this.addSticker(sticker)
                }
            },

            previewSticker(sticker) {
                this.stopHoldingSticker()
                this.stickerPreviewSource = document.activeElement
                this.previewedSticker = sticker
                this.previewsSticker = true
                this.$nextTick(() => this.$refs.stickerPreview.focus({ preventScroll: true }))
            },

            closeStickerPreview() {
                this.previewsSticker = false
                this.stickerPreviewSource?.focus({ preventScroll: true })
            },

            /**
             * Attaches a sticker, or adds it to the text where nothing can be attached.
             *
             * @param {Object} sticker
             */
            addSticker(sticker) {
                if (this.attachesStickers) {
                    this.attachSticker({ ...sticker, effect: this.effectOf(sticker) })
                } else {
                    this.addStickerToText(sticker)
                }
            },

            addStickerToText(sticker) {
                const effect = this.fitsInText(sticker) ? this.effectOf(sticker) : 'original'

                this.insertGlyph({ ...sticker, token: Glyphs.tokenWith(sticker.token, effect), effect })
            },

            // MARK: - Suggestions
            /**
             * Shows what matches the name that's being typed.
             *
             * @param {?string} text
             */
            async suggestGlyphs(text) {
                this.typedGlyph = text

                if (text === null) {
                    this.glyphSuggestions = []
                    return
                }

                await this.loadEmojiNames()

                if (this.typedGlyph === text) {
                    this.glyphSuggestions = Glyphs.suggestions(text, { stickers: this.stickers, emoji: this.customEmoji })
                    this.activeSuggestion = 0
                }
            },

            pickSuggestion({ character, glyph }) {
                const effect = glyph?.isSticker && this.fitsInText(glyph) ? this.effectOf(glyph) : 'original'

                this.completeGlyph(character ?? { ...glyph, token: Glyphs.tokenWith(glyph.token, effect), effect })
                this.suggestGlyphs(null)
            },

            onSuggestionKey(event) {
                const count = this.glyphSuggestions.length
                const actions = {
                    ArrowDown: () => this.activeSuggestion = (this.activeSuggestion + 1) % count,
                    ArrowUp: () => this.activeSuggestion = (this.activeSuggestion - 1 + count) % count,
                    Enter: () => this.pickSuggestion(this.glyphSuggestions[this.activeSuggestion]),
                    Tab: () => this.pickSuggestion(this.glyphSuggestions[this.activeSuggestion]),
                    Escape: () => this.suggestGlyphs(null),
                }

                if (count > 0 && !event.isComposing && Object.hasOwn(actions, event.key)) {
                    event.preventDefault()
                    event.stopPropagation()
                    actions[event.key]()
                }
            },

            positionPicker() {
                if (this.pickerButtonEl) {
                    this.pickerStyle = GlyphPicker.#place(this.pickerButtonEl, this.pickerHeader, this.pickerOrigin)
                }
            },

            /**
             * The header the panel stays under.
             *
             * @returns {?HTMLElement}
             */
            get pickerHeader() {
                return document.querySelector('[data-page-header]:not([hidden] *)')
            },

            /**
             * The corner the panel is placed from.
             *
             * @returns {{top: number, left: number}}
             */
            get pickerOrigin() {
                return this.$root.getBoundingClientRect()
            },
        }

        return Object.defineProperties(picker, Object.getOwnPropertyDescriptors(component))
    }

    /**
     * Separates the glyphs of a plan the user doesn't have from the rest.
     *
     * @param {Object} glyphs
     *
     * @returns {Object}
     */
    static #sort({ stickers, emoji }) {
        return {
            stickers: (stickers ?? []).filter(({ isLocked }) => !isLocked),
            lockedStickers: (stickers ?? []).filter(({ isLocked }) => isLocked),
            customEmoji: (emoji ?? []).filter(({ isLocked }) => !isLocked),
            lockedEmoji: (emoji ?? []).filter(({ isLocked }) => isLocked),
        }
    }

    /**
     * The glyphs matching what was searched for.
     *
     * @param {Object[]} glyphs
     * @param {string} text
     *
     * @returns {Object[]}
     */
    static #search(glyphs, text) {
        const query = text.trim().toLowerCase()

        return query === '' ? glyphs : glyphs.filter(({ alt, token, tags }) => [alt ?? '', token, ...tags].some((name) => name.toLowerCase().includes(query)))
    }

    /**
     * Places the panel beside its button, or as a sheet on phones.
     *
     * @param {HTMLElement} button
     * @param {?HTMLElement} header
     * @param {{top: number, left: number}} origin
     *
     * @returns {Object}
     */
    static #place(button, header, origin) {
        const { size, margin } = GlyphPicker
        const minTop = Math.max(0, header?.getBoundingClientRect().bottom ?? 0) + margin

        if (window.innerWidth < 640) {
            const probe = document.createElement('div')

            probe.style.cssText = 'position:fixed;bottom:0;left:0;height:0;width:0;pointer-events:none;'
            document.body.append(probe)

            const viewportBottom = probe.getBoundingClientRect().bottom

            probe.remove()

            return { height: `${Math.min(size, viewportBottom - minTop)}px` }
        }

        const buttonRect = button.getBoundingClientRect()
        const above = buttonRect.top - size - margin
        const top = Math.max(minTop, above < minTop ? buttonRect.bottom + margin : above)
        const left = Math.max(margin, Math.min(buttonRect.left, window.innerWidth - size - margin))

        return { top: `${top - origin.top}px`, left: `${left - origin.left}px` }
    }
}
