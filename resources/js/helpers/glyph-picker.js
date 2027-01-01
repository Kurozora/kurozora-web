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
            stickers: stickers || [],
            emojiQuery: '',
            customEmoji: emoji || [],
            hoveredSticker: null,
            hoveredEmoji: null,

            get glyphMap() {
                return Object.fromEntries([...this.stickers, ...this.customEmoji].map(({ token, url, alt, staticUrl }) => [token, { url, alt, staticUrl }]))
            },

            displayUrl(glyph) {
                return Glyphs.source(glyph)
            },

            get filteredStickers() {
                return GlyphPicker.#search(this.stickers, this.stickerQuery)
            },

            get filteredCustomEmoji() {
                return GlyphPicker.#search(this.customEmoji, this.emojiQuery)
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
                    ? { char: hovered[0], text: `:${hovered[1].replace(/ /g, '_')}:` }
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
                this.$nextTick(() => this.positionPicker())
            },

            closePicker() {
                this.pickerOpen = false
            },

            switchTab(tab) {
                this.activeTab = tab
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
     * The glyphs matching what was searched for.
     *
     * @param {Object[]} glyphs
     * @param {string} text
     *
     * @returns {Object[]}
     */
    static #search(glyphs, text) {
        const query = text.trim().toLowerCase()

        return query === '' ? glyphs : glyphs.filter(({ alt, token, tags }) => [alt, token, ...tags].some((name) => name.toLowerCase().includes(query)))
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
