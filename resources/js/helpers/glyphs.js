import EmojiNames from './emoji-names'
import Motion from './motion'

export default class Glyphs {
    /**
     * The effects of a sticker.
     *
     * @type {string[]}
     */
    static effects = ['original', 'outline', 'manga', 'puffy', 'shiny']

    /**
     * The effects that fit in a line of text.
     *
     * @type {string[]}
     */
    static inlineEffects = ['original', 'outline', 'manga']

    /**
     * The largest number of glyphs that are drawn larger without other text.
     *
     * @type {number}
     */
    static largeLimit = 3

    /**
     * The pattern of a name that's being typed.
     *
     * @type {RegExp}
     */
    static typingPattern = /(?:^|[^\p{L}\p{N}:_])(:([\w+-]{2,50}))$/u

    /**
     * The pattern of a name that was just finished.
     *
     * @type {RegExp}
     */
    static typedPattern = /(?:^|[^\p{L}\p{N}:_])(:([\w+-]{2,50}):)$/u

    /**
     * The pattern of a sticker attached below a text, above its images.
     *
     * @type {RegExp}
     */
    static attachedPattern = /(?:^|\n)[ \t]*:([\w+-]+\+large):[ \t]*(?=(?:\s*https?:\/\/\S+)*\s*$)/

    /**
     * The address of a sticker or emoji's image, still when motion is reduced.
     *
     * @param {{url: string, staticUrl: ?string}} glyph
     *
     * @returns {string}
     */
    static source({ url, staticUrl }) {
        return Motion.isReduced && staticUrl ? staticUrl : url
    }

    /**
     * The name of a sticker with its effect.
     *
     * @param {string} token
     * @param {string} effect
     * @param {boolean} isLarge
     *
     * @returns {string}
     */
    static tokenWith(token, effect, isLarge = false) {
        return [token, ...(effect === 'original' ? [] : [effect]), ...(isLarge ? ['large'] : [])].join('+')
    }

    /**
     * The sticker or emoji with the given name.
     *
     * @param {string} name
     * @param {Object} glyphs
     *
     * @returns {?Object}
     */
    static find(name, glyphs) {
        if (Object.hasOwn(glyphs, name)) {
            return glyphs[name]
        }

        const [token, ...endings] = name.split('+')
        const glyph = Object.hasOwn(glyphs, token) ? glyphs[token] : null

        if (!glyph?.isSticker) {
            return null
        }

        const isLarge = endings.at(-1) === 'large'
        const isShown = (isLarge ? Glyphs.effects : Glyphs.inlineEffects).includes(endings[0])

        return { ...glyph, effect: isShown ? endings[0] : null, isLarge }
    }

    /**
     * The name of a sticker or emoji at the end of a text.
     *
     * @param {string} text
     *
     * @returns {?Object}
     */
    static typedIn(text) {
        const finished = text.match(Glyphs.typedPattern)
        const match = finished ?? text.match(Glyphs.typingPattern)

        return match === null ? null : { name: match[2], isFinished: finished !== null }
    }

    /**
     * The emoji with the given name.
     *
     * @param {string} name
     *
     * @returns {?string}
     */
    static characterFor(name) {
        return EmojiNames.characterFor(name)
    }

    /**
     * The stickers and emoji that match what's being typed.
     *
     * @param {string} text
     * @param {{stickers: Object[], emoji: Object[]}} glyphs
     *
     * @returns {Object[]}
     */
    static suggestions(text, { stickers, emoji }) {
        const nameOf = ({ name }) => name.replace(/\s+/g, '_')
        const wordsOf = ({ token, alt, tags }) => [token, ...(alt ?? '').split(/\s+/), ...tags]
        const suggest = (glyph) => ({ type: glyph.isSticker ? 'Sticker' : 'Emoji', slug: glyph.token, title: '', glyph })

        return [
            ...EmojiNames.rank(emoji, text, nameOf, wordsOf).slice(0, 3).map(suggest),
            ...EmojiNames.search(text, 7).map(({ character, name }) => ({ type: 'Emoji', slug: name, title: '', character })),
            ...EmojiNames.rank(stickers, text, nameOf, wordsOf).slice(0, 4).map(suggest),
        ]
    }

    /**
     * Builds the inline image of a sticker or emoji.
     *
     * @param {Object} glyph
     *
     * @returns {HTMLImageElement}
     */
    static image(glyph) {
        const image = document.createElement('img')

        image.src = Glyphs.source(glyph)
        image.alt = glyph.alt ?? ''
        image.draggable = false
        image.dataset.emojiToken = glyph.token

        if (glyph.effect) {
            image.dataset.stickerEffect = glyph.effect
        }

        return image
    }

    /**
     * Replaces the shortcodes in an element's text with their images.
     *
     * @param {HTMLElement} element
     * @param {Object[]} glyphs
     */
    static draw(element, glyphs) {
        if (glyphs.length === 0) {
            return
        }

        const known = Object.fromEntries(glyphs.map((glyph) => [glyph.token, glyph]))

        Glyphs.#textsIn(element).forEach((text) => text.replaceWith(...text.data
            .split(/:([\w+-]+):/)
            .map((part, index) => {
                if (index % 2 === 0) {
                    return part
                }

                const glyph = Glyphs.find(part, known)

                return glyph === null ? `:${part}:` : Glyphs.image({ ...glyph, token: part })
            })))
    }

    /**
     * Makes each emoji in the text a button of its own.
     *
     * @param {DocumentFragment|HTMLElement} element
     */
    static separateEmoji(element) {
        const texts = Glyphs.#textsIn(element).filter((text) => !text.parentElement?.closest('a, code, pre'))

        for (const text of texts) {
            const parts = []
            let end = 0

            for (const { 0: character, index } of text.data.matchAll(EmojiNames.pattern)) {
                const button = document.createElement('span')

                button.textContent = character
                button.className = 'pointer-events-auto'
                button.dataset.glyph = character
                button.role = 'button'
                button.tabIndex = 0
                parts.push(text.data.slice(end, index), button)
                end = index + character.length
            }

            if (parts.length > 0) {
                text.replaceWith(...parts, text.data.slice(end))
            }
        }
    }

    /**
     * Whether an element has a few stickers or emoji and nothing else.
     *
     * @param {DocumentFragment|HTMLElement} element
     *
     * @returns {boolean}
     */
    static areAlone(element) {
        const images = element.querySelectorAll('img[data-emoji-token]').length
        const text = element.textContent.replace(/[\s\u200B]/g, '')
        const count = images + [...text.matchAll(EmojiNames.pattern)].length
        const hasOthers = element.querySelector('a, code, pre, li, table, img:not([data-emoji-token])') !== null

        return !hasOthers && count > 0 && count <= Glyphs.largeLimit && text.replace(EmojiNames.pattern, '') === ''
    }

    static #textsIn(element) {
        const walker = document.createTreeWalker(element, NodeFilter.SHOW_TEXT)
        const texts = []

        while (walker.nextNode()) {
            texts.push(walker.currentNode)
        }

        return texts
    }
}
