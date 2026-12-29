/**
 * Tracks which part of an image is cropped.
 */
export default class CropArea {
    /**
     * The distance between the crop area and the edges of the stage.
     *
     * @type {number}
     */
    static #inset = 16

    /**
     * The smallest side of the crop area.
     *
     * @type {number}
     */
    static #minimumSize = 60

    /**
     * How far an image can be zoomed in.
     *
     * @type {number}
     */
    static maximumZoom = 4

    #image
    #ratios
    #bounds = { left: 0, top: 0, right: 0, bottom: 0 }

    /**
     * The crop area on the stage.
     *
     * @type {{x: number, y: number, width: number, height: number}}
     */
    frame = { x: 0, y: 0, width: 0, height: 0 }

    /**
     * The position and scale of the image on the stage.
     *
     * @type {{x: number, y: number, scale: number}}
     */
    placement = { x: 0, y: 0, scale: 1 }

    /**
     * @param {{width: number, height: number}} image
     * @param {{narrowest: number, widest: number}} ratios
     */
    constructor(image, ratios) {
        this.#image = image
        this.#ratios = ratios
    }

    /**
     * Returns the largest centered part of an image that has an allowed ratio.
     *
     * @param {{width: number, height: number}} image
     * @param {{narrowest: number, widest: number}} ratios
     * @returns {{x: number, y: number, width: number, height: number}}
     */
    static centered(image, ratios) {
        const ratio = Math.min(Math.max(image.width / image.height, ratios.narrowest), ratios.widest)
        const width = Math.min(image.width, image.height * ratio)
        const height = width / ratio

        return { x: (image.width - width) / 2, y: (image.height - height) / 2, width, height }
    }

    /**
     * The part of the image inside the crop area.
     *
     * @returns {{x: number, y: number, width: number, height: number}}
     */
    get selection() {
        const { x, y, scale } = this.placement

        return {
            x: (this.frame.x - x) / scale,
            y: (this.frame.y - y) / scale,
            width: this.frame.width / scale,
            height: this.frame.height / scale,
        }
    }

    /**
     * How far the image is zoomed in.
     *
     * @returns {number}
     */
    get zoom() {
        return this.placement.scale / this.#minimumScale
    }

    /**
     * The scale at which the image just covers the crop area.
     *
     * @returns {number}
     */
    get #minimumScale() {
        return Math.max(this.frame.width / this.#image.width, this.frame.height / this.#image.height)
    }

    /**
     * Fits a part of the image into the visible part of a stage.
     *
     * @param {{left: number, top: number, right: number, bottom: number}} visible
     * @param {{x: number, y: number, width: number, height: number}} selection
     */
    layOut(visible, selection) {
        const ratio = selection.width / selection.height
        const left = visible.left + CropArea.#inset
        const top = visible.top + CropArea.#inset
        const width = visible.right - CropArea.#inset - left
        const height = visible.bottom - CropArea.#inset - top
        const frameWidth = Math.min(width, height * ratio)
        const frameHeight = frameWidth / ratio
        const scale = frameWidth / selection.width

        this.#bounds = { left, top, right: left + width, bottom: top + height }
        this.frame = { x: left + (width - frameWidth) / 2, y: top + (height - frameHeight) / 2, width: frameWidth, height: frameHeight }
        this.placement = { x: this.frame.x - selection.x * scale, y: this.frame.y - selection.y * scale, scale }
        this.#keepCovered()
    }

    /**
     * Moves the image.
     *
     * @param {number} deltaX
     * @param {number} deltaY
     */
    move(deltaX, deltaY) {
        this.placement.x += deltaX
        this.placement.y += deltaY
        this.#keepCovered()
    }

    /**
     * Zooms the image around a point on the stage.
     *
     * @param {number} zoom
     * @param {{x: number, y: number}} point
     */
    zoomTo(zoom, point = { x: this.frame.x + this.frame.width / 2, y: this.frame.y + this.frame.height / 2 }) {
        const scale = this.#minimumScale * Math.min(Math.max(zoom, 1), CropArea.maximumZoom)
        const change = scale / this.placement.scale

        this.placement = {
            x: point.x - (point.x - this.placement.x) * change,
            y: point.y - (point.y - this.placement.y) * change,
            scale,
        }
        this.#keepCovered()
    }

    /**
     * Resizes the crop area by dragging one of its corners.
     *
     * @param {{x: number, y: number, width: number, height: number}} original
     * @param {string} corner
     * @param {number} deltaX
     * @param {number} deltaY
     */
    resize(original, corner, deltaX, deltaY) {
        const { narrowest, widest } = this.#ratios
        const movesLeft = corner.endsWith('left')
        const movesTop = corner.startsWith('top')
        const right = original.x + original.width
        const bottom = original.y + original.height
        const clamp = (value, minimum, maximum) => Math.min(Math.max(value, minimum), maximum)

        const availableWidth = movesLeft ? right - this.#bounds.left : this.#bounds.right - original.x
        const availableHeight = movesTop ? bottom - this.#bounds.top : this.#bounds.bottom - original.y
        const width = clamp(
            original.width + (movesLeft ? -deltaX : deltaX),
            CropArea.#minimumSize * Math.max(narrowest, 1),
            Math.min(availableWidth, availableHeight * widest)
        )
        const height = clamp(
            original.height + (movesTop ? -deltaY : deltaY),
            Math.max(CropArea.#minimumSize, width / widest),
            Math.min(availableHeight, width / narrowest)
        )

        this.frame = { x: movesLeft ? right - width : original.x, y: movesTop ? bottom - height : original.y, width, height }
        this.#keepCovered()
    }

    /**
     * Keeps the image over the whole crop area.
     */
    #keepCovered() {
        const scale = Math.max(this.placement.scale, this.#minimumScale)
        const { x, y, width, height } = this.frame

        this.placement = {
            x: Math.min(x, Math.max(this.placement.x, x + width - this.#image.width * scale)),
            y: Math.min(y, Math.max(this.placement.y, y + height - this.#image.height * scale)),
            scale,
        }
    }
}
