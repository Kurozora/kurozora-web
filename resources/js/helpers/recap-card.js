import CardCanvas from './card-canvas'

export default class RecapCard {
    /**
     * The pixel sizes of the cards and the pixels in a point.
     *
     * @type {Object}
     */
    static sizes = {
        story: { width: 1080, height: 1920, scale: 3.6 },
        square: { width: 2160, height: 2160, scale: 7.2 },
        wide: { width: 2400, height: 1260, scale: 2400 / 474 },
    }

    /**
     * The kinds of figures.
     *
     * @type {Object}
     */
    static #figureKinds = { wall: 0, months: 1, blocks: 2, crowd: 3, clock: 4, frames: 5, portrait: 6, pair: 7, medals: 8 }

    /**
     * The width of the text beside an image on wide cards.
     *
     * @type {number}
     */
    static #sideTextWidth = 222

    /**
     * What the card shows.
     *
     * @type {Object}
     */
    #card

    /**
     * The name of the card's size.
     *
     * @type {string}
     */
    #size

    /**
     * The loaded images keyed by address.
     *
     * @type {Map<string, HTMLImageElement>}
     */
    #images = new Map()

    /**
     * The context the card is drawn in.
     *
     * @type {CanvasRenderingContext2D}
     */
    #context

    /**
     * The width of the card in points.
     *
     * @type {number}
     */
    #width

    /**
     * The height of the card in points.
     *
     * @type {number}
     */
    #height

    /**
     * Whether text reads from right to left.
     *
     * @type {boolean}
     */
    #isRightToLeft

    /**
     * The font of the page.
     *
     * @type {string}
     */
    #fontFamily = getComputedStyle(document.body).fontFamily

    /**
     * Create a new card.
     *
     * @param {Object} card
     * @param {string} size
     * @param {boolean} isRightToLeft
     */
    constructor(card, size, isRightToLeft) {
        this.#card = card
        this.#size = size
        this.#isRightToLeft = isRightToLeft
    }

    /**
     * Whether the figure sits among the text on every size.
     *
     * @returns {boolean}
     */
    get #isFigureInText() {
        return this.#card.figure?.kind === RecapCard.#figureKinds.months
    }

    /**
     * Whether the figure fills the card behind the text.
     *
     * @returns {boolean}
     */
    get #isFigureBehindText() {
        return this.#card.figure?.kind === RecapCard.#figureKinds.wall
    }

    /**
     * Draws the card.
     *
     * @returns {Promise<HTMLCanvasElement>}
     */
    async draw() {
        const { width, height, scale } = RecapCard.sizes[this.#size]
        const canvas = document.createElement('canvas')
        canvas.width = width
        canvas.height = height
        this.#context = canvas.getContext('2d')
        this.#width = width / scale
        this.#height = height / scale

        await Promise.all([
            this.#loadImages(),
            ...[500, 600, 700, 800].map((weight) => document.fonts.load(`${weight} 16px ${this.#fontFamily}`)),
        ])

        this.#context.scale(scale, scale)
        this.#context.direction = this.#isRightToLeft ? 'rtl' : 'ltr'
        this.#drawBackground()
        this.#drawContent()

        return canvas
    }

    /**
     * Loads the images of the card.
     */
    async #loadImages() {
        const { imageURL, text, figure } = this.#card
        const urls = [imageURL, ...text.map((run) => run.artwork?.url), ...(figure?.items ?? []).map((item) => item.artwork?.url)]

        await Promise.all([...new Set(urls)].filter(Boolean).map(async (url) => {
            const image = await CardCanvas.loadImage(url)

            if (image) {
                this.#images.set(url, image)
            }
        }))
    }

    // MARK: - Layout

    /**
     * Draws the colors and images behind the text.
     */
    #drawBackground() {
        const context = this.#context
        const frame = [0, 0, this.#width, this.#height]
        context.fillStyle = CardCanvas.linearGradient(context, 180, frame, CardCanvas.evenStops(this.#card.colors))
        context.fillRect(...frame)

        const isStory = this.#size === 'story'
        const image = this.#images.get(this.#card.imageURL)

        if (this.#isFigureBehindText) {
            this.#drawWall()
        } else if (image && (isStory || !this.#isFigureInText)) {
            if (this.#size === 'wide') {
                this.#drawFadingImage(image, [200, 0, this.#width - 200, this.#height], 90, 0.4)
            } else {
                const squareHeight = this.#card.number ? 0.46 : 0.66
                const height = this.#height * (isStory ? this.#card.imageHeight ?? 0.62 : squareHeight)
                this.#drawFadingImage(image, [0, this.#height - height, this.#width, height], 180, 0.34)
            }
        }
    }

    /**
     * Draws the text and the figure.
     */
    #drawContent() {
        const { heading, title, number, caption, text, textSize, numberSize, imageURL, figure } = this.#card
        const isStory = this.#size === 'story'
        const isWide = this.#size === 'wide'
        const padding = isWide ? 24 : 18
        const fullWidth = this.#width - padding * 2
        const hasSideArtwork = !this.#isFigureInText && Boolean(imageURL || figure)
        const width = isWide && hasSideArtwork ? RecapCard.#sideTextWidth : fullWidth
        const baseline = isStory ? 62 : (isWide ? 32 : 33)
        let top = baseline + (isStory ? 26 : 15)

        this.#setFont(12.5, 700)
        this.#drawText(heading, padding, baseline)
        this.#drawBrand(padding + width, baseline)

        if (!this.#isFigureBehindText) {
            this.#setFont(13.5, 600)
            this.#drawLeadingText(title, padding, width, top + 12, 0.88)
        }

        top += 22

        if (number) {
            let size = isStory ? numberSize ?? 92 : 72
            this.#setFont(size, 800)
            size = Math.min(size, size * width / Math.max(this.#measure(number), 1))

            if (this.#isFigureBehindText) {
                top = this.#height - padding - size * 0.8 - (caption ? 30 : 0) - 4
            }

            this.#setFont(size, 800)
            this.#drawLeadingText(number, padding - 2, width + 4, top + size * 0.8)
            top += size * (/\D/.test(number) ? 0.92 : 0.8) + 8

            if (caption) {
                this.#setFont(isStory ? 22 : 18, 700)
                this.#drawLeadingText(caption, padding, width, top + 18)
                top += 28
            }
        }

        const bottom = this.#height - padding
        const figureInText = figure && !this.#isFigureBehindText

        if (text.length > 0) {
            const room = bottom - top - (figureInText && !isWide ? (isStory ? 200 : 96) : 0)
            top = this.#drawParagraph(text, padding, top, width, room, isStory ? textSize ?? 22 : (isWide ? 20 : 18))
        }

        if (!figureInText) {
            return
        }

        if (isWide && !this.#isFigureInText) {
            this.#drawFigure([270, 24, this.#width - 294, this.#height - 48])
        } else {
            const gap = isStory ? 18 : 10
            this.#drawFigure([padding, top + gap, fullWidth, bottom - top - gap])
        }
    }

    /**
     * Draws the figure of the card.
     *
     * @param {number[]} frame
     */
    #drawFigure(frame) {
        const kinds = RecapCard.#figureKinds

        switch (this.#card.figure.kind) {
            case kinds.months:
                return this.#drawMonths(...frame)
            case kinds.blocks:
                return this.#drawBlocks(...frame)
            case kinds.crowd:
                return this.#drawCrowd(...frame)
            case kinds.clock:
                return this.#drawClock(...frame)
            case kinds.frames:
                return this.#drawFrames(...frame)
            case kinds.portrait:
                return this.#drawPortrait(...frame)
            case kinds.pair:
                return this.#drawPair(...frame)
            case kinds.medals:
                return this.#drawMedals(...frame)
        }
    }

    // MARK: - Text

    /**
     * Sets the font of the text that follows.
     *
     * @param {number} size
     * @param {number} weight
     */
    #setFont(size, weight) {
        this.#context.font = `${weight} ${size}px ${this.#fontFamily}`

        if ('letterSpacing' in this.#context) {
            this.#context.letterSpacing = this.#isRightToLeft ? '0px' : `${size * -0.015}px`
        }
    }

    /**
     * Returns the width of a line of text.
     *
     * @param {string} text
     * @returns {number}
     */
    #measure(text) {
        return this.#context.measureText(text).width
    }

    /**
     * Draws a line of text.
     *
     * @param {string} text
     * @param {number} x
     * @param {number} baseline
     * @param {number} opacity
     * @param {string} alignment
     */
    #drawText(text, x, baseline, opacity = 1, alignment = 'left') {
        this.#context.textAlign = alignment
        this.#context.fillStyle = `rgb(255 255 255 / ${opacity})`
        // Names in another script keep their own direction.
        const readsRightToLeft = this.#isRightToLeft && /[\p{Script=Arabic}\p{Script=Hebrew}]/u.test(text)
        this.#context.direction = readsRightToLeft ? 'rtl' : 'ltr'
        this.#context.fillText(readsRightToLeft ? text : text.trimEnd(), x, baseline)
    }

    /**
     * Draws a line of text at the side of an area where reading starts.
     *
     * @param {string} text
     * @param {number} x
     * @param {number} width
     * @param {number} baseline
     * @param {number} opacity
     */
    #drawLeadingText(text, x, width, baseline, opacity = 1) {
        this.#drawText(CardCanvas.truncate(this.#context, text, width), this.#isRightToLeft ? x + width : x, baseline, opacity, this.#isRightToLeft ? 'right' : 'left')
    }

    /**
     * Draws the Kurozora logo and name.
     *
     * @param {number} trailingX
     * @param {number} baseline
     */
    #drawBrand(trailingX, baseline) {
        this.#setFont(12.5, 600)
        this.#drawText('Kurozora', trailingX, baseline, 1, 'right')
        CardCanvas.drawLogo(this.#context, trailingX - this.#measure('Kurozora') - 19, baseline - 12, 15)
    }

    /**
     * Draws a paragraph of words and images and returns where it ends.
     *
     * @param {Object[]} runs
     * @param {number} x
     * @param {number} top
     * @param {number} width
     * @param {number} height
     * @param {number} size
     * @returns {number}
     */
    #drawParagraph(runs, x, top, width, height, size) {
        let lines = this.#paragraphLines(runs, width, size)

        while (size > 12 && (lines.length * size * 1.3 > height || lines.some((line) => line.width > width))) {
            size -= 0.5
            lines = this.#paragraphLines(runs, width, size)
        }

        lines.forEach(({ pieces }, index) => {
            const baseline = top + index * size * 1.3 + size

            for (const piece of pieces) {
                const pieceX = this.#isRightToLeft ? x + width - piece.x : x + piece.x

                if (piece.run.artwork) {
                    const { url, shape } = piece.run.artwork
                    const artworkHeight = size * 1.16
                    const artworkWidth = artworkHeight * CardCanvas.ratios[shape]
                    CardCanvas.drawArtwork(this.#context, this.#images.get(url), shape, [this.#isRightToLeft ? pieceX - artworkWidth : pieceX, baseline - size * 0.92, artworkWidth, artworkHeight])
                } else {
                    this.#drawText(piece.text, pieceX, baseline, piece.run.isStrong ? 1 : 0.72, this.#isRightToLeft ? 'right' : 'left')
                }
            }
        })

        return top + lines.length * size * 1.3
    }

    /**
     * Breaks words and images into lines.
     *
     * @param {Object[]} runs
     * @param {number} width
     * @param {number} size
     * @returns {Object[]}
     */
    #paragraphLines(runs, width, size) {
        this.#setFont(size, 700)
        const lines = [{ pieces: [], width: 0 }]
        let position = 0

        for (const word of RecapCard.#words(runs)) {
            const measured = word.map((piece) => ({
                ...piece,
                width: piece.run.artwork ? size * (1.16 * CardCanvas.ratios[piece.run.artwork.shape] + 0.2) : this.#measure(piece.text),
            }))
            const lastPiece = measured.at(-1)
            const trailingSpace = lastPiece.run.artwork ? 0 : lastPiece.width - this.#measure(lastPiece.text.trimEnd())
            const visibleWidth = measured.reduce((sum, piece) => sum + piece.width, 0) - trailingSpace

            if (position > 0 && position + visibleWidth > width) {
                lines.push({ pieces: [], width: 0 })
                position = 0
            }

            const line = lines.at(-1)
            line.width = position + visibleWidth

            for (const piece of measured) {
                const previous = line.pieces.at(-1)

                // Words of the same run are drawn in one go.
                if (previous?.run === piece.run && !piece.run.artwork) {
                    previous.text += piece.text
                } else {
                    line.pieces.push({ ...piece, x: position })
                }

                position += piece.width
            }
        }

        return lines
    }

    /**
     * Splits runs into words that never break across lines.
     *
     * @param {Object[]} runs
     * @returns {Array[]}
     */
    static #words(runs) {
        const words = []
        let isJoined = false

        for (const run of runs) {
            if (run.artwork) {
                words.push([{ run }])
                isJoined = true
                continue
            }

            // Chinese and Japanese text can break after any character except before closing punctuation.
            const pattern = /[^\s\p{Script=Han}\p{Script=Hiragana}\p{Script=Katakana}]*[\p{Script=Han}\p{Script=Hiragana}\p{Script=Katakana}]?[\p{Pe}\p{Pf}\p{Po}ー]*\s*/gu

            for (const [text] of run.text.matchAll(pattern)) {
                if (text === '') {
                    continue
                }

                if ((isJoined || /^[\p{Pe}\p{Pf}\p{Po}ー]/u.test(text)) && words.length > 0) {
                    words.at(-1).push({ run, text })
                } else {
                    words.push([{ run, text }])
                }

                isJoined = !/[\s\p{Script=Han}\p{Script=Hiragana}\p{Script=Katakana}]$/u.test(text)
            }
        }

        return words
    }

    // MARK: - Images

    /**
     * Draws an image that fades in along the given angle.
     *
     * @param {HTMLImageElement} image
     * @param {number[]} frame
     * @param {number} angle
     * @param {number} fadeLength
     */
    #drawFadingImage(image, [x, y, width, height], angle, fadeLength) {
        const { scale } = RecapCard.sizes[this.#size]
        const layer = document.createElement('canvas')
        layer.width = Math.ceil(width * scale)
        layer.height = Math.ceil(height * scale)
        const context = layer.getContext('2d')
        const frame = [0, 0, layer.width, layer.height]
        CardCanvas.drawImage(context, image, frame, 0, [0.5, 0])
        context.globalCompositeOperation = 'destination-in'
        context.fillStyle = CardCanvas.linearGradient(context, angle, frame, [[0, 'rgb(0 0 0 / 0%)'], [fadeLength, '#000']])
        context.fillRect(...frame)
        this.#context.drawImage(layer, x, y, width, height)
    }

    /**
     * Draws the artwork of an item.
     *
     * @param {Object} artwork
     * @param {number} x
     * @param {number} y
     * @param {number} height
     * @param {boolean} hasShadow
     */
    #drawArtwork({ url, shape }, x, y, height, hasShadow = false) {
        const context = this.#context
        const width = height * CardCanvas.ratios[shape]

        if (hasShadow) {
            const { scale } = RecapCard.sizes[this.#size]
            context.save()
            context.shadowColor = 'rgb(0 0 0 / 40%)'
            context.shadowBlur = 16 * scale
            context.shadowOffsetY = 6 * scale
            context.fillStyle = '#454f63'
            context.fill(CardCanvas.roundedPath(x, y, width, height, width * CardCanvas.radii[shape]))
            context.restore()
        }

        CardCanvas.drawArtwork(context, this.#images.get(url), shape, [x, y, width, height])
    }

    // MARK: - Figures

    /**
     * Draws the tilted wall of posters.
     */
    #drawWall() {
        const context = this.#context
        const artworks = this.#card.figure.items.map((item) => item.artwork)

        if (artworks.length > 0) {
            const gap = 7
            const height = this.#height > this.#width ? 112 : 96
            const width = height * CardCanvas.ratios[artworks[0].shape]
            const columns = Math.ceil((this.#width + 160) / (width + gap))
            const rows = Math.ceil((this.#height + 160) / (height + gap))

            context.save()
            context.translate(this.#width / 2, this.#height / 2)
            context.rotate(-9 * Math.PI / 180)
            context.translate(-this.#width / 2, -this.#height / 2)

            for (let row = 0; row < rows; row++) {
                for (let column = 0; column < columns; column++) {
                    this.#drawArtwork(artworks[(row * (columns + 2) + column) % artworks.length], column * (width + gap) - 80, row * (height + gap) - 80, height)
                }
            }

            context.restore()
        }

        const frame = [0, 0, this.#width, this.#height]
        context.fillStyle = CardCanvas.linearGradient(context, 180, frame, [
            [0, 'rgb(0 0 0 / 86%)'],
            [0.14, 'rgb(0 0 0 / 62%)'],
            [0.32, 'rgb(0 0 0 / 10%)'],
            [0.5, 'rgb(0 0 0 / 15%)'],
            [0.9, 'rgb(0 0 0 / 88%)'],
        ])
        context.fillRect(...frame)
    }

    /**
     * Draws the top title of each month.
     *
     * @param {number} x
     * @param {number} y
     * @param {number} width
     * @param {number} height
     */
    #drawMonths(x, y, width, height) {
        const { items } = this.#card.figure
        const columns = this.#height < 500 && items.length > 5 ? 2 : 1
        const columnWidth = (width - (columns - 1) * 14) / columns
        const rows = Math.ceil(items.length / columns)
        const rowHeight = Math.min(37, (height + 8) / rows)
        const artworkHeight = Math.min(30, rowHeight - 4)
        const size = Math.min(14, rowHeight * 0.45)
        this.#setFont(size, 500)
        const monthWidth = Math.max(size * 2.6, ...items.map((item) => this.#measure(item.detail) + 6))

        items.forEach((item, index) => {
            const rowX = x + Math.floor(index / rows) * (columnWidth + 14)
            const rowY = y - 8 + index % rows * rowHeight
            const baseline = rowY + artworkHeight / 2 + size * 0.36
            const textX = rowX + monthWidth + artworkHeight + 6

            this.#setFont(size, 500)
            this.#drawText(item.detail, rowX, baseline, 0.7)
            this.#drawArtwork(item.artwork, rowX + monthWidth, rowY, artworkHeight)
            this.#setFont(size, 600)
            this.#drawText(CardCanvas.truncate(this.#context, item.title, rowX + columnWidth - textX), textX, baseline)
        })
    }

    /**
     * Draws blocks as tall as the time they stand for.
     *
     * @param {number} x
     * @param {number} y
     * @param {number} width
     * @param {number} height
     */
    #drawBlocks(x, y, width, height) {
        const context = this.#context
        const { items } = this.#card.figure
        const gap = 4
        const minimumHeight = Math.min(34, height / items.length - gap)
        const sharedHeight = height - (minimumHeight + gap) * items.length + gap
        this.#setFont(16, 700)

        for (const item of items) {
            const blockHeight = minimumHeight + sharedHeight * item.value
            const frame = [x, y, width, blockHeight]
            const baseline = y + blockHeight - 11
            CardCanvas.drawImage(context, this.#images.get(item.artwork.url), frame, 12)
            context.fillStyle = CardCanvas.linearGradient(context, 180, frame, [[0, 'rgb(0 0 0 / 30%)'], [1, 'rgb(0 0 0 / 68%)']])
            context.fill(CardCanvas.roundedPath(...frame, 12))
            this.#drawText(item.title, x + 12, baseline)
            this.#drawText(item.detail, x + width - 12, baseline, 1, 'right')
            y += blockHeight + gap
        }
    }

    /**
     * Draws the user among a hundred people.
     *
     * @param {number} x
     * @param {number} y
     * @param {number} width
     * @param {number} height
     */
    #drawCrowd(x, y, width, height) {
        const context = this.#context
        const [{ value: position, artwork }] = this.#card.figure.items
        const columns = width > height * 1.4 ? 20 : 10
        const rows = 100 / columns
        const step = Math.min(width / columns, height / rows)
        const inset = step * 0.75
        const startX = x + (width - step * columns) / 2 + step / 2
        const startY = y + step / 2
        const userX = Math.min(Math.max(startX + position % columns * step, x + inset), x + width - inset)
        const userY = Math.min(Math.max(startY + Math.floor(position / columns) * step, y + inset), y + step * rows - inset)

        for (let index = 0; index < 100; index++) {
            if (index !== position) {
                this.#drawCircle(startX + index % columns * step, startY + Math.floor(index / columns) * step, step * 0.33, 'rgb(255 255 255 / 15%)')
            }
        }

        const radius = step * 0.68
        this.#drawCircle(userX, userY, radius * 4, CardCanvas.radialGradient(context, userX, userY, radius * 4, [[0, 'rgb(255 215 106 / 60%)'], [1, 'rgb(255 215 106 / 0%)']]))
        this.#drawCircle(userX, userY, radius + 2, '#fff')
        CardCanvas.drawImage(context, this.#images.get(artwork.url), [userX - radius, userY - radius, radius * 2, radius * 2], radius)
    }

    /**
     * Draws the hours of the day as a clock.
     *
     * @param {number} x
     * @param {number} y
     * @param {number} width
     * @param {number} height
     */
    #drawClock(x, y, width, height) {
        const context = this.#context
        const { items, title } = this.#card.figure
        const radius = Math.min(width, height) / 2
        const innerRadius = radius * 0.46
        const centerX = x + width / 2
        const centerY = y + height / 2
        const maximum = Math.max(1, ...items.map((item) => item.value))
        context.lineWidth = radius * 0.07
        context.lineCap = 'round'

        items.forEach((item, hour) => {
            const share = Math.sqrt(item.value / maximum)
            const angle = (hour * 15 - 90) * Math.PI / 180
            const outerRadius = innerRadius + radius * (0.06 + 0.44 * share)
            context.strokeStyle = `rgb(255 255 255 / ${0.35 + 0.65 * share})`
            context.beginPath()
            context.moveTo(centerX + innerRadius * Math.cos(angle), centerY + innerRadius * Math.sin(angle))
            context.lineTo(centerX + outerRadius * Math.cos(angle), centerY + outerRadius * Math.sin(angle))
            context.stroke()
        })

        const size = this.#fitFont(title, radius * 0.21, 700, innerRadius * 1.6)
        this.#drawText(title, centerX, centerY + size * 0.36, 1, 'center')
    }

    /**
     * Draws a frame of each episode.
     *
     * @param {number} x
     * @param {number} y
     * @param {number} width
     * @param {number} height
     */
    #drawFrames(x, y, width, height) {
        const { items, count } = this.#card.figure
        const gap = 6
        let best = { columns: 1, width: 0 }

        for (let columns = 1; columns <= count; columns++) {
            const rows = Math.ceil(count / columns)
            const frameWidth = Math.min((width - gap * (columns - 1)) / columns, (height - gap * (rows - 1)) / rows * 4 / 3)

            if (frameWidth > best.width) {
                best = { columns, width: frameWidth }
            }
        }

        const rows = Math.ceil(count / best.columns)
        const frameWidth = (width - gap * (best.columns - 1)) / best.columns
        const frameHeight = Math.min((height - gap * (rows - 1)) / rows, frameWidth * 1.1)

        for (let index = 0; index < count; index++) {
            const frame = [x + index % best.columns * (frameWidth + gap), y + Math.floor(index / best.columns) * (frameHeight + gap), frameWidth, frameHeight]
            CardCanvas.drawImage(this.#context, this.#images.get(items[index % items.length].artwork.url), frame, Math.min(8, frameWidth * 0.1))
        }
    }

    /**
     * Draws a single large artwork.
     *
     * @param {number} x
     * @param {number} y
     * @param {number} width
     * @param {number} height
     */
    #drawPortrait(x, y, width, height) {
        const diameter = Math.min(width, height, 210)
        this.#drawArtwork(this.#card.figure.items[0].artwork, x + (width - diameter) / 2, y + (height - diameter) / 2, diameter, true)
    }

    /**
     * Draws two titles side by side with their dates.
     *
     * @param {number} x
     * @param {number} y
     * @param {number} width
     * @param {number} height
     */
    #drawPair(x, y, width, height) {
        const gap = 14
        const captionHeight = 38
        const posterHeight = Math.min(height - captionHeight, (width - gap) / 2 * 160 / 112)
        const columnWidth = Math.min((width - gap) / 2, Math.max(posterHeight * CardCanvas.ratios.poster, 96))
        const top = y + Math.max(0, height - captionHeight - posterHeight)

        this.#card.figure.items.forEach((item, index) => {
            const columnX = x + index * (columnWidth + gap)
            const artworkHeight = Math.min(posterHeight, columnWidth / CardCanvas.ratios[item.artwork.shape])
            this.#drawArtwork(item.artwork, columnX, top + posterHeight - artworkHeight, artworkHeight, true)
            this.#setFont(11.5, 500)
            this.#drawText(item.detail ?? '', columnX, top + posterHeight + 17, 0.7)
            this.#setFont(12.5, 600)
            this.#drawText(CardCanvas.truncate(this.#context, item.title, columnWidth), columnX, top + posterHeight + 33)
        })
    }

    /**
     * Draws a medal for each milestone.
     *
     * @param {number} x
     * @param {number} y
     * @param {number} width
     * @param {number} height
     */
    #drawMedals(x, y, width, height) {
        const context = this.#context
        const isRow = width > height * 1.5
        const places = isRow ? [[0.17, 0.5, 0.165], [0.5, 0.5, 0.165], [0.83, 0.5, 0.165]] : [[0.3, 0.25, 0.25], [0.7, 0.5, 0.225], [0.31, 0.77, 0.215]]
        const boxWidth = isRow ? width : Math.min(width, height)
        const boxHeight = isRow ? height : boxWidth
        const boxX = x + (width - boxWidth) / 2
        const boxY = y + (height - boxHeight) / 2

        this.#card.figure.items.forEach((item, index) => {
            const [shareX, shareY, shareRadius] = places[index]
            const radius = isRow ? Math.min(boxWidth * shareRadius - 2, boxHeight / 2) : boxWidth * shareRadius
            const centerX = boxX + boxWidth * shareX
            const centerY = boxY + boxHeight * shareY
            const frame = [centerX - radius, centerY - radius, radius * 2, radius * 2]

            this.#drawCircle(centerX, centerY, radius, CardCanvas.linearGradient(context, 135, frame, CardCanvas.evenStops(item.colors)))
            this.#drawCircle(centerX, centerY, radius * 0.87, 'rgb(0 0 0 / 30%)')
            context.strokeStyle = 'rgb(255 255 255 / 40%)'
            context.lineWidth = 1.5
            context.stroke()

            this.#fitFont(item.detail, radius * 0.5, 800, radius * 1.4)
            this.#drawText(item.detail, centerX, centerY + radius * 0.1, 1, 'center')
            this.#fitFont(item.title, radius * 0.18, 600, radius * 1.45)
            this.#drawText(item.title, centerX, centerY + radius * 0.36, 0.9, 'center')
        })
    }

    /**
     * Draws a circle.
     *
     * @param {number} x
     * @param {number} y
     * @param {number} radius
     * @param {string|CanvasGradient} fill
     */
    #drawCircle(x, y, radius, fill) {
        this.#context.beginPath()
        this.#context.arc(x, y, radius, 0, Math.PI * 2)
        this.#context.fillStyle = fill
        this.#context.fill()
    }

    /**
     * Sets the largest font that keeps the text within the given width and returns its size.
     *
     * @param {string} text
     * @param {number} size
     * @param {number} weight
     * @param {number} width
     * @returns {number}
     */
    #fitFont(text, size, weight, width) {
        this.#setFont(size, weight)
        const fittingSize = Math.min(size, size * width / Math.max(this.#measure(text), 1))
        this.#setFont(fittingSize, weight)

        return fittingSize
    }
}
