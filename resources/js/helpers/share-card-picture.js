import CardCanvas from './card-canvas'

export default class ShareCardPicture {
    /**
     * The number of pixels in a point.
     *
     * @type {number}
     */
    static #scale = 3

    /**
     * The radius of the card's corners.
     *
     * @type {number}
     */
    static #cornerRadius = 22

    /**
     * The colors around a foil card.
     *
     * @type {string[]}
     */
    static #rimColors = ['#ffd9a0', '#f7a8d8', '#a5b4ff', '#92f0e4', '#f3ffb0', '#ffd9a0']

    /**
     * The card on the page.
     *
     * @type {HTMLElement}
     */
    #card

    /**
     * The frame of the card on the page.
     *
     * @type {DOMRect}
     */
    #bounds

    /**
     * The steps that draw the card.
     *
     * @type {Function[]}
     */
    #steps = []

    /**
     * The images the card needs keyed by address.
     *
     * @type {Map<string, ?HTMLImageElement>}
     */
    #images = new Map()

    /**
     * The context the card is drawn in.
     *
     * @type {CanvasRenderingContext2D}
     */
    #context

    /**
     * Create a new picture.
     *
     * @param {HTMLElement} card
     */
    constructor(card) {
        this.#card = card
    }

    /**
     * Draws the card the way it looks on the page.
     *
     * @param {string} name
     * @returns {Promise<File>}
     */
    async file(name) {
        if (!CardCanvas.canRead()) {
            throw new Error('The browser blocks the canvas.')
        }

        this.#measure()
        await Promise.all([...this.#images.keys()].map(async (url) => this.#images.set(url, await CardCanvas.loadImage(url))))

        const { width, height } = this.#bounds
        const canvas = document.createElement('canvas')
        canvas.width = Math.round(width * ShareCardPicture.#scale)
        canvas.height = Math.round(height * ShareCardPicture.#scale)
        this.#context = canvas.getContext('2d')
        this.#context.scale(ShareCardPicture.#scale, ShareCardPicture.#scale)
        this.#context.clip(CardCanvas.roundedPath(0, 0, width, height, ShareCardPicture.#cornerRadius))
        this.#steps.forEach((step) => step(this.#context))

        return CardCanvas.file(canvas, name, 'image/png')
    }

    // MARK: - Measuring

    /**
     * Reads where everything on the card is.
     */
    #measure() {
        // A tilted card reports skewed frames.
        const { transform, transition } = this.#card.style
        this.#card.style.transition = 'none'
        this.#card.style.transform = 'none'
        this.#bounds = this.#card.getBoundingClientRect()
        this.#addBackground()
        this.#addElements(this.#card)
        this.#addOverlay()
        this.#card.style.transform = transform
        this.#card.getBoundingClientRect()
        this.#card.style.transition = transition
    }

    /**
     * Returns the frame of an element within the card.
     *
     * @param {Element|Range} element
     * @returns {number[]}
     */
    #frame(element) {
        return this.#relativeFrame(element.getBoundingClientRect())
    }

    /**
     * Returns a frame on the page as a frame within the card.
     *
     * @param {DOMRect} rect
     * @returns {number[]}
     */
    #relativeFrame({ x, y, width, height }) {
        return [x - this.#bounds.x, y - this.#bounds.y, width, height]
    }

    /**
     * Returns the value of a custom property of the card.
     *
     * @param {string} name
     * @returns {string}
     */
    #property(name) {
        return getComputedStyle(this.#card).getPropertyValue(name).trim()
    }

    /**
     * Returns the address of the image in a custom property of the card.
     *
     * @param {string} name
     * @returns {string}
     */
    #propertyImage(name) {
        const url = this.#property(name).match(/url\(["']?(.*?)["']?\)/)[1]
        this.#images.set(url, null)

        return url
    }

    /**
     * Adds the elements within the given one.
     *
     * @param {Element} parent
     */
    #addElements(parent) {
        for (const node of parent.childNodes) {
            if (node.nodeType === Node.TEXT_NODE) {
                this.#addText(node)
            } else if (node.nodeType === Node.ELEMENT_NODE && node.getClientRects().length > 0) {
                this.#addElement(node)
            }
        }
    }

    /**
     * Adds an element and everything within it.
     *
     * @param {Element} element
     */
    #addElement(element) {
        const { cardArtwork = element.dataset.boardShape, cardHero, cardCover } = element.dataset

        if (element.matches('[data-card-background], [data-card-foil]')) {
            return
        }

        if (element.matches('[data-card-action]')) {
            this.#addSite(element)
        } else if (element.matches('[data-card-stars]')) {
            this.#addStars(element)
        } else if (element.matches('svg')) {
            const [x, y, size] = this.#frame(element)
            const { color } = getComputedStyle(element)
            this.#steps.push((context) => {
                context.fillStyle = color
                CardCanvas.drawLogo(context, x, y, size)
            })
        } else if (cardArtwork !== undefined) {
            this.#addArtwork(element, cardArtwork)
        } else if (cardHero === 'wall') {
            this.#addElements(element)
            this.#addFade(element, [[0.2, '00'], [0.68, 'cc'], [1, 'ff']])
        } else if (cardHero !== undefined) {
            const stops = element.nextElementSibling.matches('[data-card-lines]') ? [[0, '99'], [1, 'ff']] : [[0.2, '00'], [0.68, 'cc'], [1, 'ff']]
            this.#addBanner(element, stops, cardHero === 'blurred')
        } else if (cardCover !== undefined) {
            this.#addBanner(element, [[0.58, '00'], [0.99, 'ff']])
        } else {
            this.#addBox(element)
            this.#addElements(element)
        }
    }

    /**
     * Adds the background and the line above an element.
     *
     * @param {Element} element
     */
    #addBox(element) {
        const { backgroundColor, borderTopWidth, borderTopColor, borderTopLeftRadius } = getComputedStyle(element)
        const [x, y, width, height] = this.#frame(element)
        const lineWidth = parseFloat(borderTopWidth)

        this.#steps.push((context) => {
            context.fillStyle = backgroundColor
            context.fill(CardCanvas.roundedPath(x, y, width, height, parseFloat(borderTopLeftRadius)))
            context.fillStyle = borderTopColor
            context.fillRect(x, y, width, lineWidth)
        })
    }

    /**
     * Adds an image in the shape of its subject.
     *
     * @param {Element} element
     * @param {string} shape
     */
    #addArtwork(element, shape) {
        const image = element.querySelector('img')
        const [boundsX, boundsY, boundsWidth, boundsHeight] = this.#frame(element)
        const { transform } = getComputedStyle(element)
        const angle = transform === 'none' ? 0 : Math.atan2(new DOMMatrix(transform).b, new DOMMatrix(transform).a)
        const [width, height] = angle === 0 ? [boundsWidth, boundsHeight] : [element.offsetWidth, element.offsetHeight]
        const [centerX, centerY] = [boundsX + boundsWidth / 2, boundsY + boundsHeight / 2]
        const frame = [centerX - width / 2, centerY - height / 2, width, height]
        const { objectPosition } = getComputedStyle(image)
        const position = objectPosition.split(' ').map((value) => value.endsWith('%') ? parseFloat(value) / 100 : 0.5)
        const shadow = getComputedStyle(element).boxShadow.match(/^(.+?\)) \S+ (\S+)px (\S+)px/) ?? (['book', 'film'].includes(shape) ? [null, 'rgb(0 0 0 / 50%)', 12, 36] : null)
        this.#images.set(image.src, null)

        this.#steps.push((context) => {
            context.save()
            context.translate(centerX, centerY)
            context.rotate(angle)
            context.translate(-centerX, -centerY)

            if (shadow) {
                context.save()
                context.shadowColor = shadow[1]
                context.shadowOffsetY = Number(shadow[2]) * ShareCardPicture.#scale
                context.shadowBlur = Number(shadow[3]) * ShareCardPicture.#scale
                context.fillStyle = '#454f63'
                context.fill(CardCanvas.artworkPath(shape, frame), 'evenodd')
                context.restore()
            }

            CardCanvas.drawArtwork(context, this.#images.get(image.src), shape, frame, position)
            context.restore()
        })
    }

    /**
     * Fades an element into the card's color.
     *
     * @param {Element} element
     * @param {Array[]} stops
     */
    #addFade(element, stops) {
        const [x, y, width, height] = this.#frame(element)
        const base = this.#property('--card-base')

        this.#steps.push((context) => {
            context.fillStyle = CardCanvas.linearGradient(context, 180, [x, y, width, height], stops.map(([offset, opacity]) => [offset, `${base}${opacity}`]))
            context.fillRect(x, y, width, height + 0.5)
        })
    }

    /**
     * Adds an image that fades into the card's color.
     *
     * @param {Element} element
     * @param {Array[]} stops
     * @param {boolean} isBlurred
     */
    #addBanner(element, stops, isBlurred = false) {
        const { src } = element.querySelector('img')
        const [x, y, width, height] = this.#frame(element)
        const base = this.#property('--card-base')
        this.#images.set(src, null)

        this.#steps.push((context) => {
            const image = this.#images.get(src)

            if (image && isBlurred) {
                // The page enlarges the picture to hide its soft edges.
                context.save()
                context.beginPath()
                context.rect(x, y, width, height)
                context.clip()
                CardCanvas.drawImage(context, CardCanvas.blur(image), [x - width * 0.2, y - height * 0.2, width * 1.4, height * 1.4])
                context.restore()
            } else {
                CardCanvas.drawImage(context, image, [x, y, width, height])
            }

            context.fillStyle = CardCanvas.linearGradient(context, 180, [x, y, width, height], stops.map(([offset, opacity]) => [offset, `${base}${opacity}`]))
            context.fillRect(x, y, width, height + 0.5)
        })
    }

    /**
     * Adds the address of the website in place of a button.
     *
     * @param {Element} element
     */
    #addSite(element) {
        if (this.#card.querySelector('[data-card-lines]')) {
            return
        }

        const [x, y, width, height] = this.#frame(element)
        const { fontFamily } = getComputedStyle(element)

        this.#steps.push((context) => {
            context.font = `500 13px ${fontFamily}`
            context.fillStyle = 'rgb(255 255 255 / 72%)'
            context.textAlign = 'right'
            context.fillText('kurozora.app', x + width, y + height / 2 + 4.5)
            context.textAlign = 'left'
        })
    }

    /**
     * Adds the stars of a rating.
     *
     * @param {Element} element
     */
    #addStars(element) {
        const { color } = getComputedStyle(element)
        const rating = Number(this.#card.closest('[data-share-looks]').dataset.rating)
        const frames = Array.from(element.children, (star) => this.#frame(star))

        this.#steps.push((context) => {
            context.fillStyle = context.strokeStyle = color
            context.lineWidth = 1
            context.lineJoin = 'round'

            frames.forEach(([x, y, size], index) => {
                const star = ShareCardPicture.#star(x + size / 2, y + size / 2 + 0.4, size * 0.44)
                context.stroke(star)
                context.save()

                if (index + 1 > rating) {
                    context.beginPath()
                    context.rect(x, y, size / 2, size)
                    context.clip()
                }

                context.fill(star)
                context.restore()
            })
        })
    }

    /**
     * Returns the outline of a star.
     *
     * @param {number} centerX
     * @param {number} centerY
     * @param {number} radius
     * @returns {Path2D}
     */
    static #star(centerX, centerY, radius) {
        const path = new Path2D()

        for (let point = 0; point < 10; point++) {
            const angle = (point * 36 - 90) * Math.PI / 180
            const distance = point % 2 === 0 ? radius : radius * 0.45
            path.lineTo(centerX + distance * Math.cos(angle), centerY + distance * Math.sin(angle))
        }

        path.closePath()

        return path
    }

    /**
     * Adds the lines of a text.
     *
     * @param {Text} node
     */
    #addText(node) {
        const element = node.parentElement
        const style = getComputedStyle(element)
        const [clipX, , clipWidth] = this.#frame(element)
        const isTruncated = style.textOverflow === 'ellipsis' && element.scrollWidth > element.clientWidth

        for (const { text, frame: [x, y, , height] } of this.#textLines(node)) {
            this.#steps.push((context) => {
                context.font = `${style.fontWeight} ${style.fontSize} ${style.fontFamily}`
                context.direction = style.direction
                context.fillStyle = style.color

                if ('letterSpacing' in context) {
                    context.letterSpacing = style.letterSpacing === 'normal' ? '0px' : style.letterSpacing
                }

                const { fontBoundingBoxAscent, fontBoundingBoxDescent } = context.measureText(text)
                const baseline = y + (height - fontBoundingBoxAscent - fontBoundingBoxDescent) / 2 + fontBoundingBoxAscent
                context.fillText(isTruncated ? CardCanvas.truncate(context, text, clipX + clipWidth - x) : text, x, baseline)
            })
        }
    }

    /**
     * Returns the lines the browser broke a text into.
     *
     * @param {Text} node
     * @returns {Object[]}
     */
    #textLines(node) {
        const lines = []
        const range = document.createRange()
        let offset = 0

        for (const character of node.data) {
            range.setStart(node, offset)
            offset += character.length
            range.setEnd(node, offset)
            const rect = range.getClientRects()[0]
            const line = lines.at(-1)

            if (!rect || (/\s/.test(character) && (rect.width === 0 || !line))) {
                continue
            }

            if (!line || (rect.width > 0 && rect.top - line.top > rect.height / 2)) {
                lines.push({ text: character, top: rect.top, left: rect.left, height: rect.height })
            } else {
                line.text += character
                line.left = rect.width > 0 ? Math.min(line.left, rect.left) : line.left
            }
        }

        return lines.map(({ text, top, left, height }) => ({
            text: text.replace(/\s+/g, ' ').trimEnd(),
            frame: this.#relativeFrame(new DOMRect(left, top, 0, height)),
        }))
    }

    // MARK: - Background

    /**
     * Adds the color, glow and foil behind the content.
     */
    #addBackground() {
        const { width, height } = this.#bounds
        const base = this.#property('--card-base')
        const accents = [1, 2, 3, 4].map((index) => this.#property(`--card-accent-${index}`))
        const hasGlow = accents[0] !== '' && !this.#card.querySelector('[data-card-hero], [data-card-cover]')

        this.#steps.push((context) => {
            context.fillStyle = base
            context.fillRect(0, 0, width, height)

            if (!hasGlow) {
                return
            }

            // The glow reaches past the card like it does on the page.
            const glows = [[0.18, 0.18, 0.5, 0.45], [0.78, 0.82, 0.48, 0.4], [0.82, 0.22, 0.5, 0.42], [0.22, 0.78, 0.45, 0.4]]

            glows.forEach(([shareX, shareY, shareWidth, shareHeight], index) => {
                const accent = accents[3 - index]
                context.save()
                context.translate(width * (shareX * 1.6 - 0.3), height * (shareY * 1.6 - 0.3))
                context.scale(width * 1.6 * shareWidth, height * 1.6 * shareHeight)
                context.fillStyle = CardCanvas.radialGradient(context, 0, 0, 1, [[0, accent], [0.72, `${accent}00`]])
                context.fillRect(-1, -1, 2, 2)
                context.restore()
            })
        })

        if (this.#isFoil) {
            this.#addFoil(false)
        }
    }

    /**
     * Whether the card has a foil finish.
     *
     * @returns {boolean}
     */
    get #isFoil() {
        return this.#card.dataset.shareCard === 'foil'
    }

    /**
     * Adds the foil and the rim above the content.
     */
    #addOverlay() {
        if (!this.#isFoil) {
            return
        }

        const { width, height } = this.#bounds
        this.#addFoil(true)
        this.#steps.push((context) => {
            const rim = context.createConicGradient(120 * Math.PI / 180, width / 2, height / 2)
            CardCanvas.evenStops(ShareCardPicture.#rimColors).forEach(([offset, color]) => rim.addColorStop(offset, color))
            const outline = CardCanvas.roundedPath(0, 0, width, height, ShareCardPicture.#cornerRadius)
            outline.addPath(CardCanvas.roundedPath(3, 3, width - 6, height - 6, ShareCardPicture.#cornerRadius - 3))
            context.fillStyle = rim
            context.fill(outline, 'evenodd')
        })
    }

    /**
     * Adds the holographic layers.
     *
     * @param {boolean} isAboveContent
     */
    #addFoil(isAboveContent) {
        const { width, height } = this.#bounds
        const [lightX, lightY] = [width * 0.4, height * 0.3]
        const etching = this.#propertyImage('--foil-etching')
        const glitter = this.#propertyImage('--foil-glitter')
        const rainbow = ['#c4605a', '#b89a4a', '#6ea957', '#4aa8a0', '#5a72c4', '#9a5cc0']
        const bands = [[0, 60], [0.12, 0], [0.24, 60], [0.31, 40], [0.4, 60], [0.52, 7], [0.64, 60], [0.7, 33], [0.78, 60], [0.89, 0], [1, 60]]

        this.#addBlend('color-dodge', isAboveContent ? 0.3 : 0.8, (context) => [
            CardCanvas.linearGradient(context, 180, [0, height * -0.6, width, height * 3], CardCanvas.evenStops([...rainbow, ...rainbow, rainbow[0]])),
            CardCanvas.linearGradient(context, 115, [width * -0.52, 0, width * 2.3, height], bands.map(([offset, opacity]) => [offset, `rgb(0 0 0 / ${opacity}%)`])),
            this.#pattern(context, etching),
        ])

        if (isAboveContent) {
            this.#addBlend('overlay', 0.5, (context) => [
                CardCanvas.radialGradient(context, lightX, lightY, Math.hypot(width * 0.6, height * 0.7), [
                    [0, '#fff'],
                    [0.2, 'rgb(255 255 255 / 50%)'],
                    [0.48, 'rgb(255 255 255 / 8%)'],
                    [1, 'rgb(0 0 0 / 47%)'],
                ]),
            ])
            return
        }

        this.#addBlend('screen', 0.9, (context) => [
            CardCanvas.linearGradient(context, 115, [width * -1.2, 0, width * 3, height], CardCanvas.evenStops(['#ffd0e6', '#fff3b8', '#b9ffe4', '#bcd0ff', '#f0c0ff', '#ffd0e6'])),
            CardCanvas.radialGradient(context, lightX, lightY, Math.max(width, height) * 0.65, [
                [0, 'rgb(0 0 0 / 0%)'],
                [0.55, 'rgb(0 0 0 / 60%)'],
                [1, 'rgb(0 0 0 / 93%)'],
            ]),
            this.#pattern(context, glitter),
        ])
    }

    /**
     * Returns a repeated texture.
     *
     * @param {CanvasRenderingContext2D} context
     * @param {string} url
     * @returns {CanvasPattern|string}
     */
    #pattern(context, url) {
        const image = this.#images.get(url)

        if (!image) {
            return 'transparent'
        }

        const pattern = context.createPattern(image, 'repeat')
        pattern.setTransform(new DOMMatrix().scale(256 / image.naturalWidth))

        return pattern
    }

    /**
     * Adds layers that blend with everything below them.
     *
     * @param {string} mode
     * @param {number} opacity
     * @param {Function} fills
     */
    #addBlend(mode, opacity, fills) {
        const { width, height } = this.#bounds

        this.#steps.push((context) => {
            const layer = document.createElement('canvas')
            layer.width = context.canvas.width
            layer.height = context.canvas.height
            const layerContext = layer.getContext('2d')
            layerContext.scale(ShareCardPicture.#scale, ShareCardPicture.#scale)

            for (const fill of fills(layerContext)) {
                layerContext.fillStyle = fill
                layerContext.fillRect(0, 0, width, height)
            }

            context.save()
            context.globalCompositeOperation = mode
            context.globalAlpha = opacity
            context.drawImage(layer, 0, 0, width, height)
            context.restore()
        })
    }
}
