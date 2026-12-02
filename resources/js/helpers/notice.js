// notice.js

export default class NoticeManager {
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
        const player = document.querySelector('[data-music-player]')
        const playerCard = player && !player.classList.contains('translate-y-full') ? player.firstElementChild : null

        if (!playerCard) {
            return `calc(env(safe-area-inset-bottom) + ${this.#bottomPadding}px)`
        }

        return `${window.innerHeight - playerCard.getBoundingClientRect().top + this.#bottomPadding}px`
    }
}
