/**
 * Draws the images made of text on a solid color.
 */
export default class GeneratedImage {
    /**
     * The size of a generated image of each kind.
     *
     * @type {Object<string, {width: number, height: number}>}
     */
    static sizes = {
        profile: { width: 400, height: 400 },
        banner: { width: 1500, height: 500 },
    }

    /**
     * The colors behind generated images.
     *
     * @type {string[]}
     */
    static colors = ['#0088ff', '#34c759', '#ff8d28', '#cb30e0', '#ff383c', '#00c3d0', '#ff2d55', '#00c0e8', '#ffcc00', '#ac7f5e']

    /**
     * The font styles of a monogram.
     *
     * @type {Object<string, {family: string, width: number}>}
     */
    static fonts = {
        standard: { family: 'system-ui, sans-serif', width: 1 },
        rounded: { family: 'ui-rounded, "SF Pro Rounded", "Hiragino Maru Gothic ProN", "Arial Rounded MT Bold", Quicksand, system-ui, sans-serif', width: 1 },
        serif: { family: 'ui-serif, "New York", Georgia, "Times New Roman", serif', width: 1 },
        compressed: { family: 'system-ui, sans-serif', width: 0.55 },
    }

    /**
     * Returns the color of text on the given color.
     *
     * @param {string} color
     * @returns {string}
     */
    static textColor(color) {
        const [red, green, blue] = [1, 3, 5]
            .map((start) => parseInt(color.slice(start, start + 2), 16) / 255)
            .map((value) => value <= 0.04045 ? value / 12.92 : ((value + 0.055) / 1.055) ** 2.4)

        return 0.2126 * red + 0.7152 * green + 0.0722 * blue > 0.5 ? '#000000' : '#ffffff'
    }

    /**
     * Returns the initials of a name.
     *
     * @param {string} name
     * @returns {string}
     */
    static initials(name) {
        const words = name.replace(/^\P{L}+/u, '').split(/\s+/).filter(Boolean)
        const letters = [words.at(0), words.length > 1 ? words.at(-1) : null].map((word) => word?.match(/[\p{L}\p{N}]/u)?.[0] ?? '')

        return [...(letters.join('') || [...name][0] || '?').toUpperCase()].slice(0, 2).join('')
    }

    /**
     * Draws the monogram that stands for a missing image.
     *
     * @param {string} kind
     * @param {string} initials
     * @returns {HTMLCanvasElement}
     */
    static placeholder(kind, initials) {
        const text = initials.charAt(0) + initials.slice(1).toLowerCase()
        const hash = [...text].reduce((sum, character) => sum * 31 + character.codePointAt(0), 0)

        return GeneratedImage.monogram(kind, { text: initials, style: 'standard', weight: 700, color: GeneratedImage.colors[hash % GeneratedImage.colors.length] })
    }

    /**
     * Draws a monogram.
     *
     * @param {string} kind
     * @param {{text: string, style: string, weight: number, color: string}} monogram
     * @returns {HTMLCanvasElement}
     */
    static monogram(kind, { text, style, weight, color }) {
        const font = GeneratedImage.fonts[style]

        return GeneratedImage.#draw(kind, { text, color, size: 0.4, weight, family: font.family, stretch: font.width })
    }

    /**
     * Draws an emoji.
     *
     * @param {string} kind
     * @param {{text: string, color: string}} emoji
     * @returns {HTMLCanvasElement}
     */
    static emoji(kind, { text, color }) {
        return GeneratedImage.#draw(kind, { text, color, size: 0.46 })
    }

    /**
     * Draws a kaomoji.
     *
     * @param {string} kind
     * @param {{text: string, color: string}} kaomoji
     * @returns {HTMLCanvasElement}
     */
    static kaomoji(kind, { text, color }) {
        return GeneratedImage.#draw(kind, { text, color, size: 0.27 })
    }

    /**
     * Draws text in the middle of a solid color.
     *
     * @param {string} kind
     * @param {{text: string, color: string, size: number, weight: number, family: string, stretch: number}} options
     * @returns {HTMLCanvasElement}
     */
    static #draw(kind, { text, color, size, weight = 400, family = 'system-ui, sans-serif', stretch = 1 }) {
        const { width, height } = GeneratedImage.sizes[kind]
        const canvas = document.createElement('canvas')
        const context = canvas.getContext('2d')
        const padding = height / 15

        canvas.width = width
        canvas.height = height
        context.fillStyle = color
        context.fillRect(0, 0, width, height)
        context.fillStyle = GeneratedImage.textColor(color)
        context.font = `${weight} ${height * size}px ${family}`

        const { width: textWidth, actualBoundingBoxAscent: ascent, actualBoundingBoxDescent: descent } = context.measureText(text)
        const scale = Math.min(1, (width - padding * 2) / (textWidth * stretch))

        context.translate(width / 2, height / 2)
        context.scale(scale * stretch, scale)
        context.fillText(text, -textWidth / 2, (ascent - descent) / 2)

        return canvas
    }
}
