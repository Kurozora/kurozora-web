import Glyphs from '../glyphs'
import Motion from '../motion'

export default class Danmaku {
    /**
     * The time a comment takes to cross the video, in milliseconds.
     *
     * @type {number}
     */
    static duration = 7000

    /**
     * The distance between two comments in a lane.
     *
     * @type {number}
     */
    static gap = 40

    /**
     * The share of the video's height comments fly in.
     *
     * @type {number}
     */
    static heightShare = 0.7

    /**
     * The layer comments fly across.
     *
     * @type {HTMLElement}
     */
    #layer = document.createElement('div')

    /**
     * The comment that entered each lane last.
     *
     * @type {HTMLElement[]}
     */
    #lanes = []

    /**
     * Whether the video is playing.
     *
     * @type {boolean}
     */
    #isPlaying = false

    /**
     * The speed the video plays at.
     *
     * @type {number}
     */
    #rate = 1

    /**
     * The size of the comments, where 1 is the default.
     *
     * @type {number}
     */
    #size = 1

    /**
     * The speed of the comments, where 1 is the default.
     *
     * @type {number}
     */
    #speed = 1

    constructor() {
        this.#layer.dataset.watchDanmaku = ''
        this.#layer.setAttribute('aria-hidden', 'true')
    }

    /**
     * Puts the layer over a video.
     *
     * @param {HTMLElement} container
     */
    attach(container) {
        this.clear()
        container.append(this.#layer)
    }

    /**
     * Changes the look of the comments.
     *
     * @param {Object} look
     */
    setLook({ size, speed, opacity }) {
        this.#size = size / 100
        this.#speed = speed / 100
        this.#layer.style.opacity = String(opacity / 100)
    }

    /**
     * Sends a comment across the video.
     *
     * @param {Object} comment
     */
    fly({ text, glyphs, isOwn, isWellLiked }) {
        const width = this.#layer.clientWidth

        if (Motion.isReduced || width === 0 || !this.#layer.checkVisibility()) {
            return
        }

        const fontSize = Math.max(15, Math.min(30, width * 0.021)) * this.#size
        const laneHeight = fontSize * 1.65
        const laneCount = Math.max(1, Math.floor(this.#layer.clientHeight * Danmaku.heightShare / laneHeight))
        const comment = document.createElement('span')

        comment.textContent = text
        Glyphs.draw(comment, glyphs)
        comment.style.fontSize = `${fontSize}px`
        comment.toggleAttribute('data-own', isOwn)
        comment.toggleAttribute('data-well-liked', isWellLiked)
        this.#layer.append(comment)

        const freeLane = this.#freeLane(laneCount, width, comment.offsetWidth)

        if (freeLane === -1 && !isOwn && !isWellLiked) {
            comment.remove()

            return
        }

        const lane = freeLane === -1 ? Math.floor(Math.random() * laneCount) : freeLane

        comment.style.top = `${fontSize * 0.8 + lane * laneHeight}px`
        this.#lanes[lane] = comment

        const animation = comment.animate([
            { transform: `translateX(${width}px)` },
            { transform: `translateX(-${comment.offsetWidth}px)` },
        ], { duration: Danmaku.duration / this.#speed })

        animation.playbackRate = this.#rate
        animation.onfinish = () => comment.remove()

        if (!this.#isPlaying) {
            animation.pause()
        }
    }

    /**
     * Moves or holds the comments with the video.
     *
     * @param {boolean} isPlaying
     */
    setPlaying(isPlaying) {
        this.#isPlaying = isPlaying
        this.#animations.forEach((animation) => isPlaying ? animation.play() : animation.pause())
    }

    /**
     * Matches the speed of the video.
     *
     * @param {number} rate
     */
    setRate(rate) {
        this.#rate = rate
        this.#animations.forEach((animation) => animation.updatePlaybackRate(rate))
    }

    /**
     * Removes every comment from the video.
     */
    clear() {
        this.#layer.replaceChildren()
        this.#lanes = []
    }

    /**
     * The movements of the comments on screen.
     *
     * @returns {Animation[]}
     */
    get #animations() {
        return [...this.#layer.children].flatMap((comment) => comment.getAnimations())
    }

    /**
     * The first lane a comment crosses without touching the one before it, or -1.
     *
     * @param {number} laneCount
     * @param {number} width
     * @param {number} commentWidth
     *
     * @returns {number}
     */
    #freeLane(laneCount, width, commentWidth) {
        const start = this.#layer.getBoundingClientRect().left
        const arrival = width / (width + commentWidth)

        for (let lane = 0; lane < laneCount; lane++) {
            const last = this.#lanes[lane]

            if (!last?.isConnected) {
                return lane
            }

            const right = last.getBoundingClientRect().right - start + Danmaku.gap
            const departure = right / (width + last.offsetWidth)

            if (right < width && departure < arrival) {
                return lane
            }
        }

        return -1
    }
}
