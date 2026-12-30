import Motion from './motion'

export default class Glyphs {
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
     * Builds the inline image of a sticker or emoji.
     *
     * @param {{token: string, url: string, staticUrl: ?string, alt: ?string}} glyph
     *
     * @returns {HTMLImageElement}
     */
    static image(glyph) {
        const image = document.createElement('img')

        image.src = Glyphs.source(glyph)
        image.alt = glyph.alt ?? ''
        image.draggable = false
        image.dataset.emojiToken = glyph.token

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

        const known = new Map(glyphs.map((glyph) => [glyph.token, glyph]))
        const walker = document.createTreeWalker(element, NodeFilter.SHOW_TEXT)
        const texts = []

        while (walker.nextNode()) {
            texts.push(walker.currentNode)
        }

        texts.forEach((text) => text.replaceWith(...text.data
            .split(/:([\w+-]+):/)
            .map((part, index, parts) => {
                if (index % 2 === 0) {
                    return part
                }

                return known.has(part) ? Glyphs.image(known.get(part)) : `:${part}:`
            })))
    }
}
