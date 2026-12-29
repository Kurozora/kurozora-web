import CardCanvas from '../card-canvas'

/**
 * Opens picked images and turns them into files to upload.
 */
export default class PickedPhoto {
    /**
     * The number of bytes in which the marks of an animation are found.
     *
     * @type {number}
     */
    static #headerLength = 65536

    /**
     * Returns whether a file moves when shown.
     *
     * @param {File} file
     * @returns {Promise<boolean>}
     */
    static async isAnimated(file) {
        if (file.type === 'image/gif') {
            return true
        }

        if (!['image/webp', 'image/png', 'image/apng'].includes(file.type)) {
            return false
        }

        const bytes = await file.slice(0, PickedPhoto.#headerLength).arrayBuffer()
        const header = new TextDecoder('latin1').decode(bytes)

        return header.includes(file.type === 'image/webp' ? 'ANIM' : 'acTL')
    }

    /**
     * Draws a part of an image.
     *
     * @param {HTMLImageElement} image
     * @param {{x: number, y: number, width: number, height: number}} selection
     * @param {number} maximumWidth
     * @returns {HTMLCanvasElement}
     */
    static crop(image, selection, maximumWidth) {
        const canvas = document.createElement('canvas')
        const context = canvas.getContext('2d')

        canvas.width = Math.round(Math.min(maximumWidth, selection.width))
        canvas.height = Math.round(canvas.width * selection.height / selection.width)
        context.imageSmoothingQuality = 'high'
        context.drawImage(image, selection.x, selection.y, selection.width, selection.height, 0, 0, canvas.width, canvas.height)

        return canvas
    }

    /**
     * Returns a canvas as a file small enough to upload.
     *
     * @param {HTMLCanvasElement} canvas
     * @param {string} name
     * @param {string} fallbackType
     * @returns {Promise<File>}
     */
    static async file(canvas, name, fallbackType) {
        const file = await CardCanvas.file(canvas, name, 'image/webp')

        // Safari returns a PNG when asked for WebP.
        return file.type === 'image/webp' && await PickedPhoto.#isWebP(file) ? file : CardCanvas.file(canvas, name, fallbackType)
    }

    /**
     * Returns whether a file really holds a WebP image.
     *
     * @param {File} file
     * @returns {Promise<boolean>}
     */
    static async #isWebP(file) {
        const header = new TextDecoder('latin1').decode(await file.slice(8, 12).arrayBuffer())

        return header === 'WEBP'
    }
}
