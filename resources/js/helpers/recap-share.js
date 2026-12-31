import CardCanvas from './card-canvas'
import CSSColor from './css-color'
import ShareLink from './share-link'

export default class RecapShare {
    /**
     * Where each card size places its content.
     *
     * @type {Object<string, Object>}
     */
    static sizes = {
        story: {
            width: 1080,
            height: 1920,
            scale: 1,
            header: { center: 206, scale: 1 },
            title: { top: 345, size: 56 },
            genres: { top: 591, size: 56, gap: 81, rows: 5, columnWidth: 972 },
            comparison: {
                scale: 1,
                artworkWidth: 320,
                textWidth: 600,
                nameLines: 3,
                entries: [
                    { top: 580, artworkX: 704, textX: 56 },
                    { top: 1200, artworkX: 56, textX: 424 },
                ],
                glow: [
                    { rows: [0, 1096 / 1920], frame: [0, 0, 1080, 1096] },
                    { rows: [1096 / 1920, 1], frame: [0, 1096, 1080, 824] },
                ],
            },
            period: { top: 286, size: 83 },
        },
        square: {
            width: 1080,
            height: 1080,
            scale: 2,
            header: { center: 88, scale: 0.85 },
            title: { top: 154, size: 48 },
            genres: { top: 320, size: 46, gap: 34, rows: 5, columnWidth: 972 },
            comparison: {
                scale: 0.6875,
                artworkWidth: 220,
                textWidth: 704,
                nameLines: 3,
                entries: [
                    { top: 316, artworkX: 806, textX: 54 },
                    { top: 692, artworkX: 54, textX: 322 },
                ],
                glow: [
                    { rows: [0, 1096 / 1920], frame: [0, 0, 1080, 669] },
                    { rows: [1096 / 1920, 1], frame: [0, 669, 1080, 411] },
                ],
            },
            period: { top: 142, size: 64 },
            sections: { top: 318, height: 708, columns: [1, 1, 1, 2] },
        },
        wide: {
            width: 1200,
            height: 630,
            scale: 2,
            header: { center: 70, scale: 0.75 },
            title: { top: 114, size: 40 },
            genres: { top: 240, size: 36, gap: 30, rows: 3, columnWidth: 530 },
            comparison: {
                scale: 0.65,
                artworkWidth: 208,
                textWidth: 286,
                nameLines: 5,
                entries: [
                    { top: 254, artworkX: 54, textX: 290 },
                    { top: 254, artworkX: 634, textX: 870 },
                ],
                glow: [{ rows: [0, 0.54], frame: [0, 0, 1200, 630] }],
            },
            period: { top: 36, size: 50 },
            sections: { top: 168, height: 412, columns: [1, 2, 3, 2] },
        },
    }

    /**
     * The address of each card layout's glow field.
     *
     * @type {Object}
     */
    static glows = {
        genres: '/images/backgrounds/recap/share-glow-genres.png',
        comparison: '/images/backgrounds/recap/share-glow-comparison.png',
        summary: '/images/backgrounds/recap/share-glow-summary.png',
    }

    /**
     * The lowest point the summary's list may reach.
     *
     * @type {number}
     */
    static summaryBottom = 1800

    /**
     * The share of the shorter artwork that stacked summary artworks overlap by.
     *
     * @type {number}
     */
    static summaryArtworkOverlap = 0.3

    /**
     * The worker that paints the glows.
     *
     * @type {?Worker}
     */
    #worker = null

    /**
     * The glow requests awaiting the worker keyed by ID.
     *
     * @type {Map<number, {resolve: Function, reject: Function}>}
     */
    #glowRequests = new Map()

    /**
     * The ID of the next glow request.
     *
     * @type {number}
     */
    #nextGlowRequestID = 0

    /**
     * The rendered cards keyed by the button that shares them and their size.
     *
     * @type {Map<string, {signature: string, file: File}>}
     */
    #files = new Map()

    /**
     * The renders in progress keyed by what they render.
     *
     * @type {Map<string, Promise<File>>}
     */
    #renders = new Map()

    /**
     * The card waiting on canvas access.
     *
     * @type {?string}
     */
    #pendingKey = null

    /**
     * Whether the share sheet is open.
     *
     * @type {boolean}
     */
    #isSharing = false

    /**
     * The colors and font of the current theme.
     *
     * @type {?Object}
     */
    #theme = null

    constructor() {
        document.addEventListener('click', (event) => {
            const button = event.target.closest('[data-recap-share]')

            if (button) {
                event.preventDefault()
                this.#share(button)
            } else if (event.target.closest('[data-recap-share-retry]')) {
                event.preventDefault()
                this.#retry()
            }
        })
    }

    /**
     * Returns the page's share cards.
     *
     * @returns {?Object}
     */
    #payload() {
        const source = document.querySelector('[data-recap-share-cards]')

        return source ? JSON.parse(source.dataset.recapShareCards) : null
    }

    /**
     * Returns the picture of the given card, or `null` when the browser blocks the canvas.
     *
     * @param {string} key
     * @param {string} size
     * @returns {Promise<?File>}
     */
    async picture(key, size = 'story') {
        const payload = this.#payload()

        return payload?.cards[key] && CardCanvas.canRead() ? this.#file(key, payload, size) : null
    }

    /**
     * Shares the card of the given button.
     *
     * @param {HTMLElement} button
     */
    async #share(button) {
        const payload = this.#payload()
        const key = button.dataset.recapShare

        if (!payload?.cards[key] || this.#isSharing || button.getAttribute('aria-busy') === 'true') {
            return
        }

        // Reading the canvas during the tap lets a browser that blocks it ask for access.
        if (!CardCanvas.canRead()) {
            this.#pendingKey = key
            this.#setCanvasPromptShown(true)
            return
        }

        button.setAttribute('aria-busy', 'true')

        let file
        try {
            file = await this.#file(key, payload)
        } catch (error) {
            console.error(error)
            return
        } finally {
            button.removeAttribute('aria-busy')
        }

        // The share promise settles only once the sheet closes.
        this.#isSharing = true
        try {
            await this.#deliver(file)
        } catch (error) {
            if (error.name !== 'AbortError' && error.name !== 'NotAllowedError') {
                console.error(error)
            }
        } finally {
            this.#isSharing = false
        }
    }

    /**
     * Shares the card that waited on canvas access once the browser allows it.
     */
    #retry() {
        if (!CardCanvas.canRead()) {
            return
        }

        this.#setCanvasPromptShown(false)

        const button = this.#pendingKey ? document.querySelector(`[data-recap-share="${CSS.escape(this.#pendingKey)}"]`) : null
        if (button) {
            this.#share(button)
        }
    }

    /**
     * Shows or hides the prompt to allow canvas access.
     *
     * @param {boolean} isShown
     */
    #setCanvasPromptShown(isShown) {
        window.dispatchEvent(new CustomEvent(isShown ? 'open-modal' : 'close-modal', { detail: { id: 'recap-canvas-access' } }))
    }

    /**
     * Returns the rendered image of a card, rendering it when needed.
     *
     * @param {string} key
     * @param {Object} payload
     * @param {string} size
     * @returns {Promise<File>}
     */
    #file(key, payload, size = 'story') {
        const card = payload.cards[key]
        const theme = this.#readTheme()
        const name = size === 'story' ? key : `${key}-${size}`
        const signature = JSON.stringify([card, payload.brand, size, theme])
        const cached = this.#files.get(name)

        if (cached?.signature === signature) {
            return Promise.resolve(cached.file)
        }

        if (!this.#renders.has(signature)) {
            this.#renders.set(signature, this.render(card, payload.brand, size, theme)
                .then((blob) => {
                    const file = new File([blob], `${payload.fileName}-${name}.png`, { type: 'image/png' })
                    this.#files.set(name, { signature, file })
                    return file
                })
                .finally(() => this.#renders.delete(signature)))
        }

        return this.#renders.get(signature)
    }

    /**
     * Opens the share sheet with the given file, or saves it where there is none.
     *
     * @param {File} file
     */
    async #deliver(file) {
        if (navigator.canShare?.({ files: [file] })) {
            await navigator.share({ files: [file] })
        } else {
            ShareLink.save(file)
        }
    }

    /**
     * Renders the given card to a PNG.
     *
     * @param {Object} card
     * @param {Object} brand
     * @param {string} size
     * @param {Object} theme
     * @returns {Promise<Blob>}
     */
    async render(card, brand, size = 'story', theme = this.#readTheme()) {
        const canvas = await this.draw(card, brand, size, theme)

        return new Promise((resolve, reject) => canvas.toBlob((blob) => (blob ? resolve(blob) : reject(new Error('The card could not be encoded.'))), 'image/png'))
    }

    /**
     * Draws the given card.
     *
     * @param {Object} card
     * @param {Object} brand
     * @param {string} size
     * @param {Object} theme
     * @returns {Promise<HTMLCanvasElement>}
     */
    async draw(card, brand, size = 'story', theme = this.#readTheme()) {
        this.#theme = theme
        await document.fonts.ready
        await Promise.all([400, 500, 600].map((weight) => document.fonts.load(`${weight} 48px ${this.#theme.fontFamily}`)))

        const layout = RecapShare.sizes[size]
        const canvas = document.createElement('canvas')
        canvas.width = layout.width * layout.scale
        canvas.height = layout.height * layout.scale
        const context = canvas.getContext('2d')

        await this.#drawGlow(context, card.layout, layout, brand.colors)
        context.scale(layout.scale, layout.scale)
        this.#drawHeader(context, brand, layout)

        switch (card.layout) {
            case 'genres':
                this.#drawGenres(context, card, layout)
                break
            case 'comparison':
                await this.#drawComparison(context, card, layout)
                break
            default:
                await this.#drawSummary(context, card, layout)
        }

        return canvas
    }

    /**
     * Returns the colors and font of the current theme.
     *
     * @returns {Object}
     */
    #readTheme() {
        const style = getComputedStyle(document.body)
        const color = (name, fallback) => style.getPropertyValue(name).trim() || fallback

        return {
            background: RecapShare.#hex(color('--bg-primary-color', '#353A50')),
            secondaryBackground: color('--bg-secondary-color', '#454F63'),
            primaryText: color('--primary-text-color', '#EEEEEE'),
            secondaryText: color('--secondary-text-color', '#AFAFAF'),
            fontFamily: style.fontFamily,
        }
    }

    /**
     * Returns the given CSS color as an sRGB hex color.
     *
     * @param {string} color
     * @returns {string}
     */
    static #hex(color) {
        const context = document.createElement('canvas').getContext('2d', { willReadFrequently: true })
        context.fillStyle = color
        context.fillRect(0, 0, 1, 1)

        return '#' + Array.from(context.getImageData(0, 0, 1, 1).data.slice(0, 3), (channel) => channel.toString(16).padStart(2, '0')).join('')
    }

    // MARK: - Glow

    /**
     * Paints the glow of the given layout in the recap colors.
     *
     * @param {CanvasRenderingContext2D} context
     * @param {string} name
     * @param {Object} layout
     * @param {string[]} colors
     */
    async #drawGlow(context, name, layout, colors) {
        const pixels = await this.#paintGlow(name, layout, colors)
        context.putImageData(new ImageData(pixels, context.canvas.width, context.canvas.height), 0, 0)
    }

    /**
     * Returns the glow of the given layout painted by the worker.
     *
     * @param {string} name
     * @param {Object} layout
     * @param {string[]} colors
     * @returns {Promise<Uint8ClampedArray>}
     */
    #paintGlow(name, layout, colors) {
        this.#worker ??= this.#makeWorker()
        const id = this.#nextGlowRequestID++
        const regions = name === 'comparison' ? layout.comparison.glow : [{ rows: [0, 1], frame: [0, 0, layout.width, layout.height] }]

        return new Promise((resolve, reject) => {
            this.#glowRequests.set(id, { resolve, reject })
            this.#worker.postMessage({
                id,
                url: new URL(RecapShare.glows[name], window.location.href).href,
                regions: regions.map(({ rows, frame }) => ({ rows, frame: frame.map((length) => length * layout.scale) })),
                width: layout.width * layout.scale,
                height: layout.height * layout.scale,
                first: colors[0],
                second: colors[1],
                background: this.#theme.background,
            })
        })
    }

    /**
     * Returns the worker that paints the glows.
     *
     * @returns {Worker}
     */
    #makeWorker() {
        const worker = new Worker(new URL('./recap-share-glow.worker.js', import.meta.url), { type: 'module' })

        worker.addEventListener('message', (event) => {
            const request = this.#glowRequests.get(event.data.id)

            if (request) {
                this.#glowRequests.delete(event.data.id)
                event.data.error ? request.reject(new Error(event.data.error)) : request.resolve(event.data.pixels)
            }
        })

        return worker
    }

    // MARK: - Text

    /**
     * Sets the context's font.
     *
     * @param {CanvasRenderingContext2D} context
     * @param {number} weight
     * @param {number} size
     */
    #setFont(context, weight, size) {
        context.font = `${weight} ${size}px ${this.#theme.fontFamily}`

        if ('letterSpacing' in context) {
            context.letterSpacing = `${-0.02 * size}px`
        }
    }

    /**
     * Returns the baseline of a line box with the given top and height in the context's font.
     *
     * @param {CanvasRenderingContext2D} context
     * @param {number} top
     * @param {number} lineHeight
     * @returns {number}
     */
    #baseline(context, top, lineHeight) {
        const metrics = context.measureText('Hg')
        const ascent = metrics.fontBoundingBoxAscent ?? metrics.actualBoundingBoxAscent
        const descent = metrics.fontBoundingBoxDescent ?? metrics.actualBoundingBoxDescent

        return top + (lineHeight - (ascent + descent)) / 2 + ascent
    }

    /**
     * Returns the text broken into lines that fit the width.
     *
     * @param {CanvasRenderingContext2D} context
     * @param {string} text
     * @param {number} maxWidth
     * @param {number} maxLines
     * @returns {string[]}
     */
    #wrap(context, text, maxWidth, maxLines) {
        const fits = (line) => context.measureText(line).width <= maxWidth
        const lines = []
        let line = ''

        for (const word of text.split(/\s+/).filter(Boolean)) {
            const candidate = line ? `${line} ${word}` : word

            if (fits(candidate)) {
                line = candidate
                continue
            }

            if (line) {
                lines.push(line)
            }

            // A word wider than the line breaks where it runs out of room.
            line = word
            while (!fits(line) && line.length > 1) {
                let end = line.length - 1
                while (end > 1 && !fits(line.slice(0, end))) end--
                lines.push(line.slice(0, end))
                line = line.slice(end)
            }
        }

        if (line) {
            lines.push(line)
        }

        if (lines.length <= maxLines) {
            return lines
        }

        const kept = lines.slice(0, maxLines)
        let last = `${kept[maxLines - 1]}…`
        while (!fits(last) && last.length > 1) {
            last = `${last.slice(0, -2).trimEnd()}…`
        }
        kept[maxLines - 1] = last

        return kept
    }

    /**
     * Draws lines of text in consecutive line boxes from the given top.
     *
     * @param {CanvasRenderingContext2D} context
     * @param {string[]} lines
     * @param {number} x
     * @param {number} top
     * @param {number} lineHeight
     */
    #drawLines(context, lines, x, top, lineHeight) {
        lines.forEach((line, index) => context.fillText(line, x, this.#baseline(context, top + index * lineHeight, lineHeight)))
    }

    // MARK: - Header

    /**
     * Draws the Re:CAP wordmark and the Kurozora brand along the top.
     *
     * @param {CanvasRenderingContext2D} context
     * @param {Object} brand
     * @param {Object} layout
     */
    #drawHeader(context, brand, layout) {
        const { center, scale } = layout.header
        context.fillStyle = this.#theme.primaryText
        context.textAlign = 'left'

        this.#setFont(context, 600, 55 * scale)
        context.fillText(brand.wordmark, 54, center + context.measureText('H').actualBoundingBoxAscent / 2)

        this.#setFont(context, 600, 46 * scale)
        const nameWidth = context.measureText(brand.name).width
        const nameX = layout.width - 54 - nameWidth
        context.fillText(brand.name, nameX, center + context.measureText('H').actualBoundingBoxAscent / 2)

        const logoSize = 42 * scale
        CardCanvas.drawLogo(context, nameX - 10 * scale - logoSize, center - logoSize / 2, logoSize)
    }

    /**
     * Draws a card's title and its secondary subtitle beneath.
     *
     * @param {CanvasRenderingContext2D} context
     * @param {string} title
     * @param {string} subtitle
     * @param {Object} layout
     */
    #drawTitleBlock(context, title, subtitle, layout) {
        const { top, size } = layout.title
        const lineHeight = size * 1.12
        const width = layout.width - 108
        this.#setFont(context, 600, size)
        context.fillStyle = this.#theme.primaryText
        context.fillText(this.#wrap(context, title, width, 1)[0], 54, this.#baseline(context, top, lineHeight))
        context.fillStyle = this.#theme.secondaryText
        context.fillText(this.#wrap(context, subtitle, width, 1)[0], 54, this.#baseline(context, top + lineHeight, lineHeight))
    }

    // MARK: - Cards

    /**
     * Draws the ranked genres or themes with the minutes spent on each.
     *
     * @param {CanvasRenderingContext2D} context
     * @param {Object} card
     * @param {Object} layout
     */
    #drawGenres(context, card, layout) {
        this.#drawTitleBlock(context, card.title, card.subtitle, layout)

        const { size, gap, rows, columnWidth } = layout.genres
        const lineHeight = size * 1.215
        const indent = 96 * size / 56
        const width = columnWidth - indent
        this.#setFont(context, 600, size)

        card.items.forEach((item, index) => {
            const top = layout.genres.top + (index % rows) * (lineHeight * 2 + gap)
            const x = 52 + Math.floor(index / rows) * (columnWidth + 32)
            context.fillStyle = this.#theme.primaryText
            context.fillText(String(index + 1), x, this.#baseline(context, top, lineHeight))
            context.fillText(this.#wrap(context, item.name, width, 1)[0], x + indent, this.#baseline(context, top, lineHeight))

            if (item.detail) {
                context.fillStyle = this.#theme.secondaryText
                context.fillText(this.#wrap(context, item.detail, width, 1)[0], x + indent, this.#baseline(context, top + lineHeight, lineHeight))
            }
        })
    }

    /**
     * Draws this year's top title with last year's.
     *
     * @param {CanvasRenderingContext2D} context
     * @param {Object} card
     * @param {Object} layout
     */
    async #drawComparison(context, card, layout) {
        this.#drawTitleBlock(context, card.title, card.subtitle, layout)

        const artworks = await Promise.all(card.entries.map((entry) => CardCanvas.loadImage(entry.artwork.url)))
        const { scale, artworkWidth, textWidth, nameLines, entries } = layout.comparison
        const posterHeight = artworkWidth * 1.5

        card.entries.forEach((entry, index) => {
            const { top, artworkX, textX } = entries[index]
            const size = RecapShare.#artworkSize(entry.artwork.shape, artworkWidth, posterHeight)
            const artworkTop = top + (posterHeight - size.height) / 2
            this.#drawArtwork(context, artworks[index], entry.artwork, artworkX + (artworkWidth - size.width) / 2, artworkTop, size.width, size.height, false)

            // The year's top lines up with the artwork's top.
            this.#setFont(context, 600, 44 * scale)
            context.fillStyle = this.#theme.secondaryText
            context.fillText(entry.year, textX, artworkTop + context.measureText(entry.year).actualBoundingBoxAscent)

            // Long names step down in size until they fit their lines and stay clear of the detail.
            let nameSize = 80 * scale
            const isTooLong = () => {
                const { length } = this.#wrap(context, entry.name, textWidth, Infinity)
                return length > nameLines || length * nameSize * 1.19 > 310 * scale
            }
            this.#setFont(context, 500, nameSize)
            while (nameSize > 44 * scale && isTooLong()) {
                nameSize -= 4 * scale
                this.#setFont(context, 500, nameSize)
            }
            context.fillStyle = this.#theme.primaryText
            this.#drawLines(context, this.#wrap(context, entry.name, textWidth, nameLines), textX, top + 89 * scale, nameSize * 1.19)

            if (entry.detail) {
                this.#setFont(context, 600, 42 * scale)
                context.fillStyle = this.#theme.secondaryText
                context.fillText(this.#wrap(context, entry.detail, textWidth, 1)[0], textX, this.#baseline(context, top + 408 * scale, 42 * scale * 1.2))
            }
        })
    }

    /**
     * Draws the period's total and top titles beside a stack of each section's top artwork.
     *
     * @param {CanvasRenderingContext2D} context
     * @param {Object} card
     * @param {Object} layout
     */
    async #drawSummary(context, card, layout) {
        const { top: periodTop, size: periodSize } = layout.period
        const totalSize = periodSize / 2
        context.textAlign = 'center'
        this.#setFont(context, 600, periodSize)
        context.fillStyle = this.#theme.primaryText
        context.fillText(card.period, layout.width / 2, this.#baseline(context, periodTop, periodSize * 1.2))

        if (card.total) {
            this.#setFont(context, 600, totalSize)
            context.fillStyle = this.#theme.secondaryText
            context.fillText(card.total, layout.width / 2, this.#baseline(context, periodTop + periodSize * 1.2 + totalSize * 0.3, totalSize * 1.2))
        }
        context.textAlign = 'left'

        const artworks = await Promise.all(card.sections.map((section) => CardCanvas.loadImage(section.artwork.url)))

        if (layout.sections) {
            this.#drawSections(context, card.sections, artworks, layout)
            return
        }

        this.#drawSummaryList(context, card.sections, this.#layoutSummary(context, card.sections))
        let top = 580
        let previousHeight = null
        card.sections.slice(0, 4).forEach((section, index) => {
            const size = RecapShare.#artworkSize(section.artwork.shape, 300, 428)

            // Each artwork overlaps the one above by the same share of the shorter of the two.
            if (previousHeight !== null) {
                top += previousHeight - RecapShare.summaryArtworkOverlap * Math.min(previousHeight, size.height)
            }
            previousHeight = size.height

            this.#drawArtwork(context, artworks[index], section.artwork, index % 2 === 0 ? 700 : 760, top, size.width, size.height, true)
        })
    }

    /**
     * Draws the summary's sections side by side, each with its top artwork beside its titles.
     *
     * @param {CanvasRenderingContext2D} context
     * @param {Object[]} sections
     * @param {Array<?HTMLImageElement>} artworks
     * @param {Object} layout
     */
    #drawSections(context, sections, artworks, layout) {
        const { top, height, columns } = layout.sections
        const spacing = 36
        const columnCount = columns[sections.length - 1]
        const rowCount = Math.ceil(sections.length / columnCount)
        const cellWidth = (layout.width - 108 - spacing * (columnCount - 1)) / columnCount
        const cellHeight = (height - spacing * (rowCount - 1)) / rowCount
        const artworkWidth = Math.min(cellWidth * 0.36, cellHeight / 1.43)
        const textX = artworkWidth + 28
        const { scale, counts } = this.#fitSections(context, sections, cellWidth - textX, cellHeight)

        sections.forEach((section, index) => {
            const x = 54 + (index % columnCount) * (cellWidth + spacing)
            const y = top + Math.floor(index / columnCount) * (cellHeight + spacing)
            const size = RecapShare.#artworkSize(section.artwork.shape, artworkWidth, artworkWidth * 1.43)
            this.#drawArtwork(context, artworks[index], section.artwork, x, y, size.width, size.height, false)

            this.#setFont(context, 600, 34 * scale)
            context.fillStyle = this.#theme.primaryText
            context.fillText(this.#wrap(context, section.title, cellWidth - textX, 1)[0], x + textX, this.#baseline(context, y, 34 * scale * 1.2))

            for (const row of this.#sectionRows(context, section, counts[index], scale, cellWidth - textX).rows) {
                context.fillStyle = this.#theme.secondaryText
                context.fillText(row.rank, x + textX, this.#baseline(context, y + row.top, 26 * scale * 1.2))
                context.fillStyle = this.#theme.primaryText
                this.#drawLines(context, row.lines, x + textX + 44 * scale, y + row.top, 26 * scale * 1.2)
            }
        })
    }

    /**
     * Returns the largest text scale whose titles fit their sections and how many each lists.
     *
     * @param {CanvasRenderingContext2D} context
     * @param {Object[]} sections
     * @param {number} width
     * @param {number} height
     * @returns {{scale: number, counts: number[]}}
     */
    #fitSections(context, sections, width, height) {
        const limit = { 1: 10, 2: 5, 3: 4 }[sections.length] ?? 3
        const counts = sections.map((section) => Math.min(3, section.items.length))
        const fits = (section, count, scale) => this.#sectionRows(context, section, count, scale, width).bottom <= height
        const isShort = (section, count, scale) => this.#sectionRows(context, section, count, scale, width).rows.every(({ lines }) => lines.length <= 4)
        let scale = 1.4

        // Titles shrink before they take more than four lines.
        while (scale > 0.8 && !sections.every((section, index) => fits(section, counts[index], scale) && isShort(section, counts[index], scale))) {
            scale -= 0.05
        }

        sections.forEach((section, index) => {
            while (counts[index] > 1 && !fits(section, counts[index], scale)) {
                counts[index]--
            }
            while (counts[index] < Math.min(limit, section.items.length) && fits(section, counts[index] + 1, scale)) {
                counts[index]++
            }
        })

        return { scale, counts }
    }

    /**
     * Returns the rows of a section's titles and where they end.
     *
     * @param {CanvasRenderingContext2D} context
     * @param {Object} section
     * @param {number} count
     * @param {number} scale
     * @param {number} width
     * @returns {{bottom: number, rows: Object[]}}
     */
    #sectionRows(context, section, count, scale, width) {
        this.#setFont(context, 500, 26 * scale)
        const rows = []
        let top = 34 * scale * 1.2 + 14 * scale

        section.items.slice(0, count).forEach((item, index) => {
            top += index > 0 ? 12 * scale : 0
            const lines = this.#wrap(context, item, width - 44 * scale, 6)
            rows.push({ rank: String(index + 1), lines, top })
            top += lines.length * 26 * scale * 1.2
        })

        return { bottom: top, rows }
    }

    /**
     * Returns how many titles each summary section lists and how large the list is drawn.
     *
     * @param {CanvasRenderingContext2D} context
     * @param {Object[]} sections
     * @returns {{counts: number[], scale: number, spacing: number}}
     */
    #layoutSummary(context, sections) {
        const limit = { 1: 10, 2: 5, 3: 4 }[sections.length] ?? 3
        const layout = { counts: sections.map((section) => Math.min(3, section.items.length)), scale: 1, spacing: 1 }
        const fits = () => this.#summaryListBottom(context, sections, layout) <= RecapShare.summaryBottom

        // Fewer sections list more titles, one round at a time while the list still fits.
        let grew = true
        while (grew) {
            grew = false
            sections.forEach((section, index) => {
                if (layout.counts[index] >= Math.min(limit, section.items.length)) {
                    return
                }

                layout.counts[index]++
                if (fits()) {
                    grew = true
                } else {
                    layout.counts[index]--
                }
            })
        }

        // Long titles tighten the gaps before shrinking the list.
        while (!fits() && layout.spacing > 0.5) {
            layout.spacing -= 0.05
        }
        while (!fits() && layout.scale > 0.72) {
            layout.scale -= 0.02
        }

        return layout
    }

    /**
     * Returns the summary list's rows at the given layout.
     *
     * @param {CanvasRenderingContext2D} context
     * @param {Object[]} sections
     * @param {Object} layout
     * @returns {{bottom: number, rows: Object[]}}
     */
    #summaryRows(context, sections, layout) {
        const { scale, spacing, counts } = layout
        const indent = 67 * scale
        const itemLineHeight = 34 * scale * 1.2
        const rows = []
        let top = 580

        sections.forEach((section, sectionIndex) => {
            if (sectionIndex > 0) {
                top += 118 * scale * spacing
            }

            rows.push({ kind: 'heading', text: section.title, x: 63 + indent, top })
            top += 48 * scale * 1.2 + 35 * scale

            this.#setFont(context, 500, 34 * scale)
            section.items.slice(0, counts[sectionIndex]).forEach((item, itemIndex) => {
                if (itemIndex > 0) {
                    top += 22 * scale
                }

                const lines = this.#wrap(context, item, 600 - indent, 3)
                rows.push({ kind: 'item', rank: String(itemIndex + 1), lines, top })
                top += lines.length * itemLineHeight
            })
        })

        return { bottom: top, rows }
    }

    /**
     * Returns where the summary list ends at the given layout.
     *
     * @param {CanvasRenderingContext2D} context
     * @param {Object[]} sections
     * @param {Object} layout
     * @returns {number}
     */
    #summaryListBottom(context, sections, layout) {
        return this.#summaryRows(context, sections, layout).bottom
    }

    /**
     * Draws the summary list at the given layout.
     *
     * @param {CanvasRenderingContext2D} context
     * @param {Object[]} sections
     * @param {Object} layout
     */
    #drawSummaryList(context, sections, layout) {
        const { scale } = layout
        const itemLineHeight = 34 * scale * 1.2

        for (const row of this.#summaryRows(context, sections, layout).rows) {
            if (row.kind === 'heading') {
                this.#setFont(context, 600, 48 * scale)
                context.fillStyle = this.#theme.primaryText
                context.fillText(row.text, row.x, this.#baseline(context, row.top, 48 * scale * 1.2))
                continue
            }

            this.#setFont(context, 500, 34 * scale)
            context.fillStyle = this.#theme.secondaryText
            context.fillText(row.rank, 63, this.#baseline(context, row.top, itemLineHeight))
            context.fillStyle = this.#theme.primaryText
            this.#drawLines(context, row.lines, 63 + 67 * scale, row.top, itemLineHeight)
        }
    }

    // MARK: - Artwork

    /**
     * Returns the size of an artwork shape at the given width and poster height.
     *
     * @param {string} shape
     * @param {number} width
     * @param {number} posterHeight
     * @returns {{width: number, height: number}}
     */
    static #artworkSize(shape, width, posterHeight) {
        switch (shape) {
            case 'square':
            case 'circle':
                return { width, height: width }
            case 'book':
            case 'film':
                return { width, height: Math.min(width * (160 / 112), posterHeight) }
            default:
                return { width, height: posterHeight }
        }
    }

    /**
     * Draws an artwork in its shape.
     *
     * @param {CanvasRenderingContext2D} context
     * @param {?HTMLImageElement} image
     * @param {Object} artwork
     * @param {number} x
     * @param {number} y
     * @param {number} width
     * @param {number} height
     * @param {boolean} isStacked
     */
    #drawArtwork(context, image, artwork, x, y, width, height, isStacked) {
        const path = CardCanvas.artworkPath(artwork.shape, [x, y, width, height])
        const fill = CSSColor.supported(artwork.color) || this.#theme.secondaryBackground

        context.save()
        if (isStacked) {
            context.shadowColor = 'rgba(0, 0, 0, 0.45)'
            context.shadowBlur = 60
            context.shadowOffsetY = 24
        }
        context.fillStyle = fill
        context.fill(path, 'evenodd')
        context.restore()

        if (!['book', 'film'].includes(artwork.shape)) {
            context.save()
            context.lineWidth = 4
            context.strokeStyle = isStacked ? 'rgba(0, 0, 0, 0.2)' : 'rgba(255, 255, 255, 0.14)'
            context.stroke(path)
            context.restore()
        }

        if (image) {
            CardCanvas.drawArtwork(context, image, artwork.shape, [x, y, width, height], [0.5, 0.5])
        }
    }
}
