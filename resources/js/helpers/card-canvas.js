export default class CardCanvas {
    /**
     * How far a pixel read back from a canvas may drift before the canvas counts as blocked.
     *
     * @type {number}
     */
    static #tolerance = 8

    /**
     * The corner radius of each artwork shape as a share of its width.
     *
     * @type {Object<string, number>}
     */
    static radii = { circle: 0.5, square: 0.2133, album: 0.05, still: 0.045, book: 4 / 112, film: 8 / 112, poster: 0.07 }

    /**
     * The width of each artwork shape as a share of its height.
     *
     * @type {Object<string, number>}
     */
    static ratios = { circle: 1, square: 1, album: 1, still: 16 / 9, book: 112 / 160, film: 112 / 160, poster: 112 / 160 }

    /**
     * The tops of the holes along each side of a film cover in its 112 by 160 box.
     *
     * @type {number[]}
     */
    static #filmHoleTops = [6.5, 23.75, 41, 58.25, 75.5, 92.75, 110, 127.25, 144.5]

    /**
     * The paths of the Kurozora logo in its 44-point box.
     *
     * @type {string[]}
     */
    static #logoPaths = [
        'M4.26356589,25.6953027 C4.25865611,30.1220323 6.11477477,34.3424354 9.36940612,37.3048315 C6.04486859,33.8984502 5.89762765,28.4720384 9.03244888,24.886623 C12.1672701,21.3012076 17.5136377,20.7811787 21.2674782,23.6965497 C25.0213187,26.6119208 25.9007262,31.9671163 23.2799805,35.9517818 C20.6592348,39.9364472 15.4332991,41.1898517 11.3205565,38.8201669 C13.8256676,40.4665942 16.7506698,41.3407107 19.7388593,41.3359375 C28.2881704,41.3359375 35.2170543,34.3335972 35.2170543,25.6953027 C35.2170543,17.0570082 28.2881704,10.0546875 19.7388593,10.0546875 C11.1924595,10.0546875 4.26356589,17.0575967 4.26356589,25.6953027 Z',
        'M1.02325581,22.9450189 C1.02325581,24.4181799 1.17548672,25.8873356 1.47831164,27.3285372 C1.40322831,26.6431228 1.36549315,25.9540748 1.36527611,25.2644961 C1.36527611,14.9125812 9.69261577,6.5201841 19.9642832,6.5201841 C30.2359506,6.5201841 38.5632903,14.9143428 38.5632903,25.2644961 C38.5632903,35.2634982 30.7941364,43.4333429 21.0084053,43.9788605 C21.3090565,43.9917791 21.610873,44 21.9150202,44 C33.4516369,44 42.8062016,34.5735271 42.8062016,22.9450189 C42.8062016,11.3165107 33.4528022,1.890625 21.9150202,1.890625 C10.3784035,1.890625 1.02325581,11.3170979 1.02325581,22.9450189 Z',
        'M0.937984496,12.890625 C3.00055919,6.51588805 8.78568735,1.96729358 15.0930233,0 C7.6776734,0 0.937984496,4.79560892 0.937984496,12.890625 Z',
    ]

    /**
     * Returns whether the page can read back what it draws on a canvas.
     *
     * @returns {boolean}
     */
    static canRead() {
        const canvas = document.createElement('canvas')
        canvas.width = 4
        canvas.height = 4
        const context = canvas.getContext('2d', { willReadFrequently: true })
        const expected = [40, 160, 220]
        context.fillStyle = `rgb(${expected.join(', ')})`
        context.fillRect(0, 0, 4, 4)

        try {
            const data = context.getImageData(0, 0, 4, 4).data

            return data.every((value, index) => index % 4 === 3 ? value === 255 : Math.abs(value - expected[index % 4]) <= CardCanvas.#tolerance)
        } catch {
            return false
        }
    }

    /**
     * Loads an image that can be drawn into an exportable canvas.
     *
     * @param {?string} url
     * @returns {Promise<?HTMLImageElement>}
     */
    static loadImage(url) {
        if (!url) {
            return Promise.resolve(null)
        }

        return new Promise((resolve) => {
            const image = new Image()
            image.crossOrigin = 'anonymous'
            image.onload = () => resolve(image)
            image.onerror = () => resolve(null)
            image.src = url
        })
    }

    /**
     * Returns the canvas as a file.
     *
     * @param {HTMLCanvasElement} canvas
     * @param {string} name
     * @param {string} type
     * @returns {Promise<File>}
     */
    static file(canvas, name, type) {
        return new Promise((resolve, reject) => canvas.toBlob(
            (blob) => blob ? resolve(new File([blob], name, { type })) : reject(new Error('The card could not be encoded.')),
            type,
            0.92
        ))
    }

    /**
     * Returns the outline of a rounded rectangle.
     *
     * @param {number} x
     * @param {number} y
     * @param {number} width
     * @param {number} height
     * @param {number} radius
     * @returns {Path2D}
     */
    static roundedPath(x, y, width, height, radius) {
        const path = new Path2D()
        path.roundRect(x, y, width, height, Math.min(radius, width / 2, height / 2))

        return path
    }

    /**
     * Returns the holes along the sides of a film cover.
     *
     * @param {number[]} frame
     * @returns {Path2D}
     */
    static #filmHoles([x, y, width, height]) {
        const [scaleX, scaleY] = [width / 112, height / 160]
        const path = new Path2D()

        for (const top of CardCanvas.#filmHoleTops) {
            for (const left of [3.5, 103]) {
                path.roundRect(x + left * scaleX, y + top * scaleY, 5.5 * scaleX, 9 * scaleY, 1.6 * scaleX)
            }
        }

        return path
    }

    /**
     * Returns the outline of an artwork, to be filled with the even-odd rule.
     *
     * @param {string} shape
     * @param {number[]} frame
     * @returns {Path2D}
     */
    static artworkPath(shape, frame) {
        const path = CardCanvas.roundedPath(...frame, CardCanvas.radii[shape] * frame[2])

        if (shape === 'film') {
            path.addPath(CardCanvas.#filmHoles(frame))
        }

        return path
    }

    /**
     * Returns a gradient that follows CSS angles within the given frame.
     *
     * @param {CanvasRenderingContext2D} context
     * @param {number} angle
     * @param {number[]} frame
     * @param {Array[]} stops
     * @returns {CanvasGradient}
     */
    static linearGradient(context, angle, [x, y, width, height], stops) {
        const radians = angle * Math.PI / 180
        const length = (Math.abs(width * Math.sin(radians)) + Math.abs(height * Math.cos(radians))) / 2
        const [centerX, centerY] = [x + width / 2, y + height / 2]
        const [offsetX, offsetY] = [Math.sin(radians) * length, Math.cos(radians) * length]

        return CardCanvas.#fill(context.createLinearGradient(centerX - offsetX, centerY + offsetY, centerX + offsetX, centerY - offsetY), stops)
    }

    /**
     * Returns a gradient around a point.
     *
     * @param {CanvasRenderingContext2D} context
     * @param {number} x
     * @param {number} y
     * @param {number} radius
     * @param {Array[]} stops
     * @returns {CanvasGradient}
     */
    static radialGradient(context, x, y, radius, stops) {
        return CardCanvas.#fill(context.createRadialGradient(x, y, 0, x, y, radius), stops)
    }

    /**
     * Adds stops to a gradient.
     *
     * @param {CanvasGradient} gradient
     * @param {Array[]} stops
     * @returns {CanvasGradient}
     */
    static #fill(gradient, stops) {
        stops.forEach(([offset, color]) => gradient.addColorStop(offset, color))

        return gradient
    }

    /**
     * Returns stops that spread the given colors evenly.
     *
     * @param {string[]} colors
     * @returns {Array[]}
     */
    static evenStops(colors) {
        return colors.map((color, index) => [index / Math.max(colors.length - 1, 1), color])
    }

    /**
     * Draws an image that covers a rounded rectangle.
     *
     * @param {CanvasRenderingContext2D} context
     * @param {?CanvasImageSource} image
     * @param {number[]} frame
     * @param {number} radius
     * @param {number[]} position
     */
    static drawImage(context, image, [x, y, width, height], radius = 0, position = [0.5, 0.5]) {
        const path = CardCanvas.roundedPath(x, y, width, height, radius)

        if (!image) {
            context.fillStyle = '#454f63'
            context.fill(path)
            return
        }

        const imageWidth = image.naturalWidth ?? image.width
        const imageHeight = image.naturalHeight ?? image.height
        const scale = Math.max(width / imageWidth, height / imageHeight)
        const sourceWidth = width / scale
        const sourceHeight = height / scale

        context.save()
        context.clip(path)
        context.imageSmoothingQuality = 'high'
        context.drawImage(image, (imageWidth - sourceWidth) * position[0], (imageHeight - sourceHeight) * position[1], sourceWidth, sourceHeight, x, y, width, height)
        context.restore()
    }

    /**
     * Draws an image in the shape of its subject.
     *
     * @param {CanvasRenderingContext2D} context
     * @param {?CanvasImageSource} image
     * @param {string} shape
     * @param {number[]} frame
     * @param {number[]} position
     */
    static drawArtwork(context, image, shape, frame, position) {
        const [x, y, width, height] = frame
        const radius = CardCanvas.radii[shape] * width

        if (shape === 'film') {
            const bandWidth = width * 12.5 / 112
            context.save()
            context.clip(CardCanvas.artworkPath(shape, frame), 'evenodd')
            CardCanvas.drawImage(context, image, frame, 0, position ?? undefined)
            context.fillStyle = 'rgb(0 0 0 / 50%)'
            context.fillRect(x, y, bandWidth, height)
            context.fillRect(x + width - bandWidth, y, bandWidth, height)
            context.restore()

            context.save()
            context.lineWidth = width * 0.7 / 112
            context.strokeStyle = 'rgb(255 255 255 / 40%)'
            context.stroke(CardCanvas.#filmHoles(frame))
            context.restore()
            return
        }

        CardCanvas.drawImage(context, image, frame, radius, position ?? [0.5, shape === 'circle' ? 0 : 0.5])

        if (shape === 'book') {
            // The spine and sheen of the site's book covers.
            context.save()
            context.globalAlpha = 0.4
            context.globalCompositeOperation = 'lighten'
            context.fillStyle = CardCanvas.linearGradient(context, 270, frame, [
                [0, 'rgba(223, 218, 218, 0.318)'],
                [0.952, 'rgba(227, 227, 227, 0.12)'],
                [0.956, 'rgb(21, 21, 20)'],
                [1, 'rgb(255, 255, 255)'],
            ])
            context.fill(CardCanvas.roundedPath(x, y, width, height, radius))
            context.restore()
        }
    }

    /**
     * Draws the Kurozora logo.
     *
     * @param {CanvasRenderingContext2D} context
     * @param {number} x
     * @param {number} y
     * @param {number} size
     */
    static drawLogo(context, x, y, size) {
        context.save()
        context.translate(x, y)
        context.scale(size / 44, size / 44)
        context.translate(0.5, 0)
        CardCanvas.#logoPaths.forEach((path) => context.fill(new Path2D(path)))
        context.restore()
    }

    /**
     * Returns the text cut off where it runs out of room.
     *
     * @param {CanvasRenderingContext2D} context
     * @param {string} text
     * @param {number} width
     * @returns {string}
     */
    static truncate(context, text, width) {
        if (context.measureText(text).width <= width) {
            return text
        }

        const characters = Array.from(text)

        while (characters.length > 0 && context.measureText(`${characters.join('')}…`).width > width) {
            characters.pop()
        }

        return `${characters.join('').trimEnd()}…`
    }

    /**
     * Returns a tiny copy of a picture that blurs when stretched.
     *
     * @param {CanvasImageSource} picture
     * @returns {HTMLCanvasElement}
     */
    static blur(picture) {
        let source = picture
        let width = picture.naturalWidth ?? picture.width
        let height = picture.naturalHeight ?? picture.height

        while (width > 9) {
            const copy = document.createElement('canvas')
            copy.width = Math.ceil(width / 2)
            copy.height = Math.ceil(height / 2)
            copy.getContext('2d').drawImage(source, 0, 0, copy.width, copy.height)
            source = copy
            ;({ width, height } = copy)
        }

        return source
    }
}
