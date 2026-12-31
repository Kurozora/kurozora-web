// notice.js

export default class NoticeManager {
    #barSelector = '[data-music-player]:not(.translate-y-full) > *, [data-library-status-bar], [data-library-action-bar]'
    #bottomPadding = 24
    #enterDuration = 250
    #holdDuration = 1250
    #exitDuration = 200
    #notice = null
    #hideTimer = null

    constructor() {
        window.addEventListener('present-notice', (event) => this.#present(event.detail?.kind))
    }

    #present(kind) {
        const region = document.querySelector('[data-notices]')
        const template = typeof kind === 'string' ? region?.querySelector(`template[data-notice="${CSS.escape(kind)}"]`) : null

        if (!template) {
            return
        }

        this.#remove()

        const notice = template.content.firstElementChild.cloneNode(true)
        region.style.bottom = this.#bottomOffset()
        region.append(notice)
        this.#notice = notice

        notice.animate([
            { opacity: 0 },
            { opacity: 1 },
        ], { duration: this.#enterDuration, easing: 'ease-out' })

        this.#hideTimer = setTimeout(() => this.#hide(notice), this.#enterDuration + this.#holdDuration)
    }

    #hide(notice) {
        const animation = notice.animate([
            { opacity: 1 },
            { opacity: 0 },
        ], { duration: this.#exitDuration, easing: 'ease-in', fill: 'forwards' })

        animation.onfinish = () => {
            notice.remove()

            if (this.#notice === notice) {
                this.#notice = null
            }
        }
    }

    #remove() {
        clearTimeout(this.#hideTimer)
        this.#notice?.remove()
        this.#notice = null
    }

    #bottomOffset() {
        const bars = [...document.querySelectorAll(this.#barSelector)].filter((bar) => getComputedStyle(bar).visibility === 'visible')

        if (bars.length === 0) {
            return `calc(env(safe-area-inset-bottom) + ${this.#bottomPadding}px)`
        }

        const top = Math.min(...bars.map((bar) => bar.getBoundingClientRect().top))

        return `${window.innerHeight - top + this.#bottomPadding}px`
    }
}
