import CommentPanel from './comment-panel'
import Danmaku from './danmaku'

export default class EpisodeStage {
    /**
     * The stored choices, by the attribute they set on the stage.
     *
     * @type {Object<string, {key: string, isOnByDefault: boolean}>}
     */
    static choices = {
        theater: { key: '_x_theaterMode', isOnByDefault: false },
        chat: { key: '_x_showChat', isOnByDefault: true },
        danmaku: { key: '_x_danmaku', isOnByDefault: true },
    }

    /**
     * The largest step the video takes on its own, in seconds.
     *
     * @type {number}
     */
    static largestStep = 3

    /**
     * The height of the timeline's wave.
     *
     * @type {number}
     */
    static waveHeight = 24

    /**
     * The stage on the page.
     *
     * @type {?HTMLElement}
     */
    #element = null

    /**
     * The player on the stage.
     *
     * @type {?Plyr}
     */
    #player = null

    /**
     * The comments beside the video.
     *
     * @type {?CommentPanel}
     */
    #panel = null

    /**
     * The comments over the video.
     *
     * @type {Danmaku}
     */
    #danmaku = new Danmaku()

    /**
     * The last second the video reported.
     *
     * @type {number}
     */
    #position = 0

    /**
     * Whether the video reports its time.
     *
     * @type {?boolean}
     */
    #isTimed = null

    /**
     * Watches for another video source.
     *
     * @type {MutationObserver}
     */
    #observer = new MutationObserver(() => this.#detect())

    constructor() {
        document.addEventListener('livewire:navigated', () => this.#mount())
        document.addEventListener('ready', (event) => this.#onReady(event), true)
        document.addEventListener('click', (event) => this.#onClick(event))

        this.#mount()
    }

    // MARK: - Page
    /**
     * Takes over the stage on the page.
     */
    #mount() {
        const element = document.querySelector('[data-watch-stage]')

        if (element === this.#element) {
            return
        }

        const previousPlayer = this.#player

        this.#observer.disconnect()
        this.#panel?.destroy()
        this.#element = element
        this.#panel = null
        this.#player = null
        previousPlayer?.destroy()
        this.#isTimed = null
        this.#position = 0

        if (!element) {
            return
        }

        this.#panel = new CommentPanel(element, this)
        this.#danmaku.setLook(JSON.parse(element.dataset.danmakuLook))
        this.#applyChoices()
        this.#observer.observe(element.querySelector('[data-watch-player]'), { childList: true, subtree: true })
        this.#detect()

        const player = element.querySelector('.plyr')?.plyr

        if (player && player !== this.#player) {
            this.#connect(player)
        }
    }

    /**
     * Matches the comments to the kind of video on the stage.
     */
    #detect() {
        const frame = this.#element.querySelector('[data-watch-player] iframe:not(#videoPlayerContainer iframe, .plyr iframe)')
        const isTimed = this.#element.hasAttribute('data-plays-episode') && frame === null

        this.#element.closest('[data-watch]').toggleAttribute('data-has-controls', frame === null)

        if (isTimed === this.#isTimed) {
            return
        }

        this.#isTimed = isTimed
        this.#element.toggleAttribute('data-timed', isTimed)
        this.#panel.reload(isTimed)
    }

    // MARK: - Player
    #onReady(event) {
        const player = event.detail?.plyr

        if (!player) {
            return
        }

        this.#mount()

        if (player !== this.#player && this.#element?.contains(player.elements.container)) {
            this.#connect(player)
        }
    }

    /**
     * Follows a player.
     *
     * @param {Plyr} player
     */
    #connect(player) {
        this.#player = player
        this.#position = player.currentTime || 0
        this.#addControls()

        const follow = (event, action) => player.on(event, () => {
            if (player === this.#player) {
                action()
            }
        })

        follow('enterfullscreen', () => this.#onFullscreen(true))
        follow('exitfullscreen', () => this.#onFullscreen(false))

        if (!this.#isTimed) {
            return
        }

        this.#danmaku.attach(player.elements.container)
        this.#panel.jump(this.#position)
        this.#drawWave()

        follow('timeupdate', () => this.#onTime())
        follow('seeked', () => this.#onTime())
        follow('playing', () => this.#danmaku.setPlaying(true))
        follow('pause', () => this.#danmaku.setPlaying(false))
        follow('waiting', () => this.#danmaku.setPlaying(false))
        follow('ended', () => this.#danmaku.setPlaying(false))
        follow('ratechange', () => this.#danmaku.setRate(player.speed))
    }

    #onTime() {
        const position = this.#player.currentTime
        const step = position - this.#position

        if (step === 0) {
            return
        }

        this.#position = position

        if (step < 0 || step > EpisodeStage.largestStep) {
            this.#danmaku.clear()
            this.#panel.jump(position)

            return
        }

        this.#panel.advance(position).forEach((comment) => this.fly(comment))
    }

    #onFullscreen(isFullscreen) {
        this.#element.toggleAttribute('data-fullscreen', isFullscreen)
        this.#danmaku.clear()
        this.#placeField()
    }

    /**
     * Moves the video to a second.
     *
     * @param {number} position
     */
    seek(position) {
        if (this.#player) {
            this.#player.currentTime = position
        }
    }

    /**
     * Returns to the page.
     */
    leaveFullscreen() {
        if (this.#player?.fullscreen.active) {
            this.#player.fullscreen.exit()
        }
    }

    /**
     * Sends a comment across the video.
     *
     * @param {Object} comment
     */
    fly(comment) {
        if (!comment.isCovered) {
            this.#danmaku.fly(comment)
        }
    }

    // MARK: - Controls
    /**
     * Adds the stage's buttons to the player.
     */
    #addControls() {
        const controls = this.#player.elements.controls
        const template = this.#element.querySelector('template[data-watch-controls]')

        if (!controls || controls.querySelector('[data-watch-toggle]')) {
            return
        }

        const buttons = template.content.cloneNode(true)
        const fullscreen = controls.querySelector('[data-plyr="fullscreen"]')

        controls.insertBefore(buttons.querySelector('[data-watch-toggle="theater"]'), fullscreen)
        controls.querySelector('.plyr__time--duration')?.after(buttons)
        this.#applyChoices()
    }

    #onClick(event) {
        const toggle = event.target.closest('[data-watch-toggle]')

        if (!toggle || !this.#element) {
            return
        }

        const choice = toggle.dataset.watchToggle
        const isOn = !this.#isOn(choice)

        if (choice === 'danmaku' && this.#element.dataset.seesDanmaku) {
            this.#element.dataset.seesDanmaku = String(isOn)
            window.Livewire.dispatch('danmaku-update', { enabled: isOn })
        } else {
            localStorage.setItem(EpisodeStage.choices[choice].key, String(isOn))
        }

        this.#applyChoices()

        if (choice === 'danmaku') {
            this.#danmaku.clear()
        }
    }

    /**
     * Whether a choice is on.
     *
     * @param {string} choice
     *
     * @returns {boolean}
     */
    #isOn(choice) {
        const { key, isOnByDefault } = EpisodeStage.choices[choice]

        if (choice === 'danmaku' && this.#element.dataset.seesDanmaku) {
            return this.#element.dataset.seesDanmaku === 'true'
        }

        return (localStorage.getItem(key) ?? String(isOnByDefault)) === 'true'
    }

    /**
     * Matches the stage to the stored choices.
     */
    #applyChoices() {
        const page = this.#element.closest('[data-watch]')

        Object.keys(EpisodeStage.choices).forEach((choice) => {
            const isOn = this.#isOn(choice) && page.hasAttribute('data-plays-video')

            page.toggleAttribute(`data-${choice}`, isOn)
            page.querySelectorAll(`[data-watch-toggle="${choice}"]`).forEach((button) => {
                button.setAttribute('aria-pressed', String(isOn))
            })
        })
        this.#placeField()
    }

    /**
     * Puts the field among the controls while the video fills the screen alone.
     */
    #placeField() {
        const field = this.#element.querySelector('[data-watch-field]')
        const duration = this.#player?.elements.controls?.querySelector('.plyr__time--duration')
        const isInControls = this.#element.hasAttribute('data-fullscreen') && !this.#isOn('chat') && Boolean(duration)

        if (isInControls && !field.closest('.plyr__controls')) {
            duration.after(field)
        } else if (!isInControls && field.closest('.plyr__controls')) {
            this.#element.querySelector('[data-watch-player]').after(field)
        }
    }

    /**
     * Draws the busiest moments above the progress bar.
     */
    #drawWave() {
        const { interval, moments } = JSON.parse(this.#element.dataset.activity)
        const progress = this.#player.elements.container.querySelector('.plyr__progress')
        const duration = this.#player.duration || Number(this.#element.dataset.duration)

        if (!progress || !duration || moments.length === 0) {
            return
        }

        const highest = Math.max(...moments.map(({ count }) => count))
        const counts = new Map(moments.map(({ position, count }) => [position, count]))
        const points = []

        for (let position = 0; position <= duration; position += interval) {
            const height = (counts.get(position) ?? 0) / highest * EpisodeStage.waveHeight

            points.push(`L${(position + interval / 2) / duration * 1000} ${EpisodeStage.waveHeight - height}`)
        }

        const wave = document.createElementNS('http://www.w3.org/2000/svg', 'svg')
        const path = document.createElementNS('http://www.w3.org/2000/svg', 'path')

        wave.setAttribute('viewBox', `0 0 1000 ${EpisodeStage.waveHeight}`)
        wave.setAttribute('preserveAspectRatio', 'none')
        wave.setAttribute('aria-hidden', 'true')
        wave.dataset.watchWave = ''
        path.setAttribute('d', `M0 ${EpisodeStage.waveHeight} ${points.join(' ')} L1000 ${EpisodeStage.waveHeight}Z`)
        wave.append(path)
        progress.prepend(wave)
    }
}
