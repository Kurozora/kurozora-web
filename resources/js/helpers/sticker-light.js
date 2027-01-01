import Motion from './motion'

export default class StickerLight {
    /**
     * The stickers that react to the light.
     *
     * @type {string}
     */
    static #stickers = '[data-sticker-large]:is([data-sticker-effect="puffy"], [data-sticker-effect="shiny"])'

    /**
     * The position of the light from -1 to 1 on both axes.
     *
     * @type {{x: number, y: number}}
     */
    static #position = { x: 0, y: 0 }

    /**
     * The part of the rainbow's full range that the pointer and scrolling use.
     *
     * @type {number}
     */
    static #pointerReach = 0.35

    /**
     * The part of its full range the rainbow moves in.
     *
     * @type {number}
     */
    static #reach = StickerLight.#pointerReach

    /**
     * The next drawing of the light.
     *
     * @type {?number}
     */
    static #frame = null

    /**
     * Starts moving the light of puffy and shiny stickers.
     */
    static listen() {
        const options = { passive: true }

        window.addEventListener('pointermove', ({ clientX, clientY }) => StickerLight.#moveTo(clientX / window.innerWidth * 2 - 1, clientY / window.innerHeight * 2 - 1), options)
        window.addEventListener('scroll', ({ target }) => {
            const offset = (target.scrollTop ?? window.scrollY) / 250

            StickerLight.#moveTo(Math.sin(offset), Math.sin(offset / 2))
        }, { ...options, capture: true })

        // Some browsers only share the device's position after a prompt.
        if (typeof window.DeviceOrientationEvent?.requestPermission !== 'function') {
            window.addEventListener('deviceorientation', ({ beta, gamma }) => {
                if (beta !== null && gamma !== null) {
                    StickerLight.#moveTo(gamma / 30, (beta - 45) / 30, 1)
                }
            }, options)
        }
    }

    static #moveTo(x, y, reach = StickerLight.#pointerReach) {
        StickerLight.#reach = reach
        StickerLight.#position = { x: Math.min(Math.max(x, -1), 1), y: Math.min(Math.max(y, -1), 1) }

        if (Motion.isReduced || StickerLight.#frame !== null) {
            return
        }

        StickerLight.#frame = requestAnimationFrame(() => {
            StickerLight.#frame = null
            StickerLight.#draw()
        })
    }

    static #draw() {
        if (document.querySelector(StickerLight.#stickers) === null) {
            return
        }

        const { x, y } = StickerLight.#position

        // At rest the light comes from the top left.
        const light = { x: x * 0.75 - 0.36, y: y * 0.75 - 0.42 }
        const shade = { x: light.x * -1.9, y: light.y * -1.9 }

        StickerLight.#update('shade', { k2: shade.x, k3: shade.y, k4: 0.5 - (shade.x + shade.y) / 2 })
        StickerLight.#update('glossAcross', { k4: 0.45 + light.x * 0.55 })
        StickerLight.#update('glossDown', { k4: 0.45 + light.y * 0.55 })
        StickerLight.#update('reflectionAcross', { k4: 0.45 - light.x * 0.8 })
        StickerLight.#update('reflectionDown', { k4: 0.45 - light.y * 0.8 })

        // A tilt in any direction moves the rainbow off the sticker.
        StickerLight.#update('foilAcross', { k4: 0.75 + x * StickerLight.#reach * 1.1 })
        StickerLight.#update('foilDown', { k4: 0.75 + y * StickerLight.#reach * 0.85 })
    }

    /**
     * Updates the steps of the effects that depend on the light.
     *
     * @param {string}                 name
     * @param {Object<string, number>} values
     */
    static #update(name, values) {
        document.querySelectorAll(`[data-sticker-light="${name}"]`).forEach((step) => {
            Object.entries(values).forEach(([attribute, value]) => step.setAttribute(attribute, value.toFixed(4)))
        })
    }
}
