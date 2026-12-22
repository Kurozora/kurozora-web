import AudioAnalysis from './audio-analysis'

export default class TimelineView {
    /**
     * The height of the time ruler in pixels.
     *
     * @type {number}
     */
    static #rulerHeight = 18

    /**
     * How close to an edge a press grabs it in pixels.
     *
     * @type {number}
     */
    static #grabDistance = 6

    /**
     * How close an edge comes before it snaps in pixels.
     *
     * @type {number}
     */
    static #snapDistance = 8

    /**
     * The closest zoom in pixels per second.
     *
     * @type {number}
     */
    static #maximumZoom = 600

    /**
     * The canvas the timeline draws on.
     *
     * @type {HTMLCanvasElement}
     */
    #canvas

    /**
     * The colors of the timeline.
     *
     * @type {Object}
     */
    #colors

    /**
     * The audio drawn under the cues.
     *
     * @type {AudioAnalysis|null}
     */
    #analysis = null

    /**
     * The cues drawn as blocks.
     *
     * @type {Object[]}
     */
    #cues = []

    /**
     * The cue being edited.
     *
     * @type {string|null}
     */
    #currentID = null

    /**
     * Whether the waveform or the spectrogram is drawn.
     *
     * @type {string}
     */
    #mode = 'waveform'

    /**
     * The zoom in pixels per second.
     *
     * @type {number}
     */
    #pixelsPerSecond = 60

    /**
     * The time at the left edge in milliseconds.
     *
     * @type {number}
     */
    #startMs = 0

    /**
     * The playback time in milliseconds.
     *
     * @type {number}
     */
    #playheadMs = 0

    /**
     * The edge being dragged.
     *
     * @type {Object|null}
     */
    #drag = null

    /**
     * The callbacks of the timeline.
     *
     * @type {Object}
     */
    #callbacks

    /**
     * Watches the canvas for size changes.
     *
     * @type {ResizeObserver}
     */
    #resizeObserver

    /**
     * The frame a redraw waits for.
     *
     * @type {number}
     */
    #frame = 0

    /**
     * Creates a timeline on a canvas.
     *
     * @param {HTMLCanvasElement} canvas - the canvas
     * @param {Object} colors - the tint, primary, secondary and background colors
     * @param {Object} callbacks - onSelect, onSeek and onEdgeChange
     */
    constructor(canvas, colors, callbacks) {
        this.#canvas = canvas
        this.#colors = colors
        this.#callbacks = callbacks
        this.#resizeObserver = new ResizeObserver(() => this.#scheduleDraw())
        this.#resizeObserver.observe(canvas)
        canvas.addEventListener('pointerdown', (event) => this.#onPointerDown(event))
        canvas.addEventListener('pointermove', (event) => this.#onPointerMove(event))
        canvas.addEventListener('pointerup', (event) => this.#onPointerUp(event))
        canvas.addEventListener('pointercancel', () => this.#cancelDrag())
        canvas.addEventListener('wheel', (event) => this.#onWheel(event), { passive: false })
    }

    /**
     * The audio drawn under the cues.
     *
     * @returns {AudioAnalysis|null}
     */
    get analysis() {
        return this.#analysis
    }

    /**
     * Sets the audio drawn under the cues.
     *
     * @param {AudioAnalysis|null} analysis - the audio
     */
    setAnalysis(analysis) {
        this.#analysis = analysis
        this.#startMs = 0

        if (analysis && this.#mode === 'spectrogram') {
            analysis.drawSpectrogram().then(() => this.#scheduleDraw())
        }

        this.#scheduleDraw()
    }

    /**
     * Sets the cues drawn as blocks.
     *
     * @param {Object[]} cues - the cues
     * @param {string|null} currentID - the cue being edited
     */
    setCues(cues, currentID) {
        this.#cues = cues
        this.#currentID = currentID
        this.#scheduleDraw()
    }

    /**
     * Shows the cue being edited.
     *
     * @param {Object|null} cue - the cue
     */
    reveal(cue) {
        if (!cue || cue.beginMs === null || cue.endMs === null) {
            return
        }

        const visibleMs = this.#visibleMs()

        if (cue.beginMs < this.#startMs || cue.endMs > this.#startMs + visibleMs) {
            this.#startMs = Math.max(0, cue.beginMs - visibleMs * 0.2)
            this.#scheduleDraw()
        }
    }

    /**
     * Moves the playhead.
     *
     * @param {number} positionMs - the playback time
     * @param {boolean} follows - whether the view keeps the playhead in sight
     */
    setPlayhead(positionMs, follows) {
        this.#playheadMs = positionMs
        const visibleMs = this.#visibleMs()

        if (follows && (positionMs < this.#startMs || positionMs > this.#startMs + visibleMs * 0.9)) {
            this.#startMs = Math.max(0, positionMs - visibleMs * 0.1)
        }

        this.#scheduleDraw()
    }

    /**
     * Draws the waveform or the spectrogram.
     *
     * @param {string} mode - waveform or spectrogram
     */
    setMode(mode) {
        this.#mode = mode

        if (mode === 'spectrogram' && this.#analysis) {
            this.#analysis.drawSpectrogram().then(() => this.#scheduleDraw())
        }

        this.#scheduleDraw()
    }

    /**
     * Zooms around the playhead.
     *
     * @param {number} factor - how much closer to look
     */
    zoom(factor) {
        this.#zoomAround(factor, this.#playheadMs)
    }

    /**
     * Stops watching the canvas.
     */
    destroy() {
        this.#resizeObserver.disconnect()
        cancelAnimationFrame(this.#frame)
    }

    /**
     * The length of time in view in milliseconds.
     *
     * @returns {number}
     */
    #visibleMs() {
        return this.#canvas.clientWidth / this.#pixelsPerSecond * 1000
    }

    /**
     * Returns the time at a point on the canvas.
     *
     * @param {number} x - the distance from the left edge
     *
     * @returns {number}
     */
    #timeAt(x) {
        return Math.max(0, Math.round(this.#startMs + x / this.#pixelsPerSecond * 1000))
    }

    /**
     * Returns the point on the canvas of a time.
     *
     * @param {number} timeMs - the time
     *
     * @returns {number}
     */
    #pointAt(timeMs) {
        return (timeMs - this.#startMs) * this.#pixelsPerSecond / 1000
    }

    /**
     * Zooms around a time.
     *
     * @param {number} factor - how much closer to look
     * @param {number} anchorMs - the time that stays in place
     */
    #zoomAround(factor, anchorMs) {
        const durationMs = this.#analysis?.durationMs ?? 0
        const minimum = durationMs > 0 ? this.#canvas.clientWidth / (durationMs / 1000) : 1
        const anchorX = this.#pointAt(anchorMs)
        this.#pixelsPerSecond = Math.max(Math.min(minimum, 60), Math.min(TimelineView.#maximumZoom, this.#pixelsPerSecond * factor))
        this.#startMs = Math.max(0, anchorMs - anchorX / this.#pixelsPerSecond * 1000)
        this.#scheduleDraw()
    }

    /**
     * Redraws on the next frame.
     */
    #scheduleDraw() {
        cancelAnimationFrame(this.#frame)
        this.#frame = requestAnimationFrame(() => this.#draw())
    }

    /**
     * Returns the times of a cue, with a dragged edge applied.
     *
     * @param {Object} cue - the cue
     * @param {number} index - the position of the cue
     *
     * @returns {number[]}
     */
    #timesOf(cue, index) {
        if (this.#drag?.index === index) {
            return this.#drag.edge === 'beginMs' ? [this.#drag.timeMs, cue.endMs] : [cue.beginMs, this.#drag.timeMs]
        }

        return [cue.beginMs, cue.endMs]
    }

    /**
     * Draws the timeline.
     */
    #draw() {
        const canvas = this.#canvas
        const width = canvas.clientWidth
        const height = canvas.clientHeight
        const scale = window.devicePixelRatio || 1

        if (canvas.width !== Math.round(width * scale) || canvas.height !== Math.round(height * scale)) {
            canvas.width = Math.round(width * scale)
            canvas.height = Math.round(height * scale)
        }

        const context = canvas.getContext('2d')
        context.setTransform(scale, 0, 0, scale, 0, 0)
        context.clearRect(0, 0, width, height)

        if (!this.#analysis || width === 0) {
            return
        }

        const top = TimelineView.#rulerHeight
        const middle = top + (height - top) / 2
        const endMs = this.#timeAt(width)

        if (this.#mode === 'spectrogram' && this.#analysis.spectrogram) {
            const image = this.#analysis.spectrogram
            const frameMs = AudioAnalysis.spectrogramFrameMs
            context.save()
            context.globalAlpha = 0.85
            context.drawImage(image, this.#startMs / frameMs, 0, (endMs - this.#startMs) / frameMs, image.height, 0, top, width, height - top)
            context.globalCompositeOperation = 'source-in'
            context.fillStyle = this.#colors.secondary
            context.fillRect(0, top, width, height - top)
            context.restore()
        } else {
            context.fillStyle = this.#colors.secondary

            for (let x = 0; x < width; x++) {
                const peak = this.#analysis.peak(this.#timeAt(x), this.#timeAt(x + 1))
                const barHeight = Math.max(1, peak * (height - top - 4))
                context.fillRect(x, middle - barHeight / 2, 1, barHeight)
            }
        }

        this.#drawRuler(context, width)
        this.#cues.forEach((cue, index) => this.#drawCue(context, cue, index, height))

        const playheadX = this.#pointAt(this.#playheadMs)

        if (playheadX >= 0 && playheadX <= width) {
            context.fillStyle = this.#colors.tint
            context.fillRect(Math.round(playheadX) - 1, 0, 2, height)
        }
    }

    /**
     * Draws the time ruler.
     *
     * @param {CanvasRenderingContext2D} context - the drawing context
     * @param {number} width - the width of the canvas
     */
    #drawRuler(context, width) {
        const stepMs = [100, 250, 500, 1000, 2000, 5000, 10000, 30000, 60000].find((step) => step * this.#pixelsPerSecond / 1000 >= 70) ?? 60000
        context.fillStyle = this.#colors.secondary
        context.font = '10px ui-sans-serif, system-ui, sans-serif'
        context.textBaseline = 'top'

        for (let timeMs = Math.floor(this.#startMs / stepMs) * stepMs; this.#pointAt(timeMs) <= width; timeMs += stepMs) {
            const x = Math.round(this.#pointAt(timeMs))
            const seconds = timeMs / 1000
            const label = Math.floor(seconds / 60) + ':' + String(Math.floor(seconds % 60)).padStart(2, '0') + (stepMs < 1000 ? '.' + String(timeMs % 1000).padStart(3, '0').slice(0, stepMs < 250 ? 2 : 1) : '')
            context.fillRect(x, 0, 1, 5)
            context.fillText(label, x + 3, 2)
        }
    }

    /**
     * Draws a cue as a block.
     *
     * @param {CanvasRenderingContext2D} context - the drawing context
     * @param {Object} cue - the cue
     * @param {number} index - the position of the cue
     * @param {number} height - the height of the canvas
     */
    #drawCue(context, cue, index, height) {
        const [beginMs, endMs] = this.#timesOf(cue, index)

        if (beginMs === null || endMs === null) {
            return
        }

        const left = this.#pointAt(beginMs)
        const right = this.#pointAt(endMs)

        if (right < 0 || left > this.#canvas.clientWidth) {
            return
        }

        const top = TimelineView.#rulerHeight
        const isCurrent = cue.id === this.#currentID
        const color = isCurrent ? this.#colors.tint : this.#colors.primary
        context.save()
        context.globalAlpha = isCurrent ? 0.22 : 0.08
        context.fillStyle = color
        context.fillRect(left, top, right - left, height - top)
        context.globalAlpha = isCurrent ? 1 : 0.5
        context.fillRect(Math.round(left), top, 2, height - top)
        context.fillRect(Math.round(right) - 2, top, 2, height - top)
        context.globalAlpha = 1
        context.fillStyle = isCurrent ? this.#colors.tint : this.#colors.secondary
        context.font = '11px ui-sans-serif, system-ui, sans-serif'
        context.fillText(String(index + 1), Math.max(left, 0) + 5, top + 4)
        context.restore()
    }

    /**
     * Returns the edge under a point.
     *
     * @param {number} x - the distance from the left edge
     *
     * @returns {Object|null}
     */
    #edgeAt(x) {
        let nearest = null

        this.#cues.forEach((cue, index) => {
            for (const edge of ['beginMs', 'endMs']) {
                if (cue[edge] === null) {
                    continue
                }

                const distance = Math.abs(this.#pointAt(cue[edge]) - x)
                const isBetter = nearest === null || distance < nearest.distance || (distance === nearest.distance && cue.id === this.#currentID)

                if (distance <= TimelineView.#grabDistance && isBetter) {
                    nearest = { index, edge, distance }
                }
            }
        })

        return nearest
    }

    /**
     * Returns a dragged time snapped to nearby edges and onsets.
     *
     * @param {number} x - the distance from the left edge
     *
     * @returns {number}
     */
    #snappedTime(x) {
        const timeMs = this.#timeAt(x)
        const snapMs = TimelineView.#snapDistance / this.#pixelsPerSecond * 1000
        const targets = this.#cues.flatMap((cue, index) => index === this.#drag.index ? [] : [cue.beginMs, cue.endMs]).filter((target) => target !== null)
        const onset = this.#analysis?.nearestOnset(timeMs, snapMs)

        if (onset !== null && onset !== undefined) {
            targets.push(onset)
        }

        const nearest = targets.reduce((best, target) => Math.abs(target - timeMs) < Math.abs(best - timeMs) ? target : best, Infinity)

        return Math.abs(nearest - timeMs) <= snapMs ? nearest : timeMs
    }

    /**
     * Grabs an edge, picks a cue or seeks.
     *
     * @param {PointerEvent} event - the press
     */
    #onPointerDown(event) {
        if (!this.#analysis) {
            return
        }

        const x = event.offsetX
        const edge = this.#edgeAt(x)

        if (edge) {
            this.#canvas.setPointerCapture(event.pointerId)
            this.#drag = { index: edge.index, edge: edge.edge, timeMs: this.#cues[edge.index][edge.edge] }
            this.#callbacks.onSelect?.(edge.index)
            return
        }

        const timeMs = this.#timeAt(x)
        const index = this.#cues.findIndex((cue) => cue.beginMs !== null && cue.endMs !== null && timeMs >= cue.beginMs && timeMs <= cue.endMs && event.offsetY > TimelineView.#rulerHeight)

        if (index >= 0 && !event.altKey) {
            this.#callbacks.onSelect?.(index)
        } else {
            this.#callbacks.onSeek?.(timeMs)
        }
    }

    /**
     * Drags an edge or shows that one can be grabbed.
     *
     * @param {PointerEvent} event - the move
     */
    #onPointerMove(event) {
        if (!this.#drag) {
            this.#canvas.style.cursor = this.#analysis && this.#edgeAt(event.offsetX) ? 'ew-resize' : ''
            return
        }

        const cue = this.#cues[this.#drag.index]
        const timeMs = this.#snappedTime(event.offsetX)
        this.#drag.timeMs = this.#drag.edge === 'beginMs' ? Math.min(timeMs, cue.endMs - 1) : Math.max(timeMs, cue.beginMs + 1)
        this.#scheduleDraw()
    }

    /**
     * Applies a dragged edge.
     *
     * @param {PointerEvent} event - the release
     */
    #onPointerUp(event) {
        const drag = this.#drag

        if (!drag) {
            return
        }

        this.#drag = null
        this.#canvas.releasePointerCapture?.(event.pointerId)

        if (drag.timeMs !== this.#cues[drag.index]?.[drag.edge]) {
            this.#callbacks.onEdgeChange?.(drag.index, drag.edge, drag.timeMs)
        }

        this.#scheduleDraw()
    }

    /**
     * Lets go of a dragged edge without applying it.
     */
    #cancelDrag() {
        this.#drag = null
        this.#scheduleDraw()
    }

    /**
     * Scrolls or zooms the timeline.
     *
     * @param {WheelEvent} event - the scroll
     */
    #onWheel(event) {
        if (!this.#analysis) {
            return
        }

        event.preventDefault()

        if (event.ctrlKey || event.metaKey) {
            this.#zoomAround(Math.exp(-event.deltaY / 200), this.#timeAt(event.offsetX))
            return
        }

        const delta = Math.abs(event.deltaX) > Math.abs(event.deltaY) ? event.deltaX : event.deltaY
        const maximumStartMs = Math.max(0, this.#analysis.durationMs - this.#visibleMs())
        this.#startMs = Math.max(0, Math.min(maximumStartMs, this.#startMs + delta / this.#pixelsPerSecond * 1000))
        this.#scheduleDraw()
    }
}
