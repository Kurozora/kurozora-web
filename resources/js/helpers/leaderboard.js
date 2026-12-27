import Motion from './motion'

/**
 * Pins the signed-in user's leaderboard row until the list reaches it.
 */
export default class Leaderboard {
    /**
     * The session storage key of a pending jump to the user's row.
     *
     * @type {string}
     */
    static #jumpKey = 'leaderboard-jump'

    /**
     * The pinned row.
     *
     * @type {HTMLElement|null}
     */
    #bar = null

    /**
     * The user's row in the list.
     *
     * @type {HTMLElement|null}
     */
    #row = null

    /**
     * Watches the list for the user's row.
     *
     * @type {MutationObserver|null}
     */
    #listObserver = null

    /**
     * Watches the user's row reach the pinned row.
     *
     * @type {IntersectionObserver|null}
     */
    #rowObserver = null

    /**
     * Mounts the pinned row after every navigation.
     */
    constructor() {
        document.addEventListener('livewire:navigate', (event) => this.#jump(event))
        document.addEventListener('livewire:navigated', () => this.#mount())

        if (document.readyState !== 'loading') {
            this.#mount()
        }
    }

    /**
     * Wires up the pinned row on the current page.
     */
    #mount() {
        const bar = document.querySelector('[data-own-rank-bar]')

        if (bar && bar === this.#bar) {
            return
        }

        this.#unmount()
        this.#bar = bar

        if (!bar) {
            return
        }

        this.#listObserver = new MutationObserver(() => this.#watchRow())
        this.#listObserver.observe(bar.parentElement, { childList: true, subtree: true })
        this.#watchRow()
    }

    /**
     * Stops watching the previous page.
     */
    #unmount() {
        this.#listObserver?.disconnect()
        this.#rowObserver?.disconnect()
        this.#listObserver = null
        this.#rowObserver = null
        this.#row = null
        this.#bar = null
    }

    /**
     * Follows the user's row once the list has it.
     */
    #watchRow() {
        const row = this.#bar.parentElement.querySelector('[data-own-rank]')

        if (row === this.#row) {
            return
        }

        this.#rowObserver?.disconnect()
        this.#row = row

        if (!row) {
            this.#setReached(false)
            return
        }

        const lockup = this.#bar.firstElementChild.firstElementChild
        const inset = Math.round(this.#bar.getBoundingClientRect().bottom - lockup.getBoundingClientRect().top)

        this.#rowObserver = new IntersectionObserver(([entry]) => {
            this.#setReached(entry.boundingClientRect.top < entry.rootBounds.bottom)
        }, { rootMargin: `0px 0px -${inset}px 0px` })
        this.#rowObserver.observe(row)

        if (sessionStorage.getItem(Leaderboard.#jumpKey)) {
            sessionStorage.removeItem(Leaderboard.#jumpKey)
            requestAnimationFrame(() => row.scrollIntoView({ behavior: Motion.scrollBehavior, block: 'center' }))
        }
    }

    /**
     * Fades the pinned row out once the list reaches the user's row.
     *
     * @param {boolean} reached
     */
    #setReached(reached) {
        this.#bar.classList.toggle('opacity-0', reached)
        this.#bar.classList.toggle('pointer-events-none', reached)
        this.#bar.inert = reached
    }

    /**
     * Scrolls to the user's row, or opens the page that has it.
     *
     * @param {CustomEvent} event
     */
    #jump(event) {
        const link = this.#bar?.querySelector('a[href]')

        if (!link || event.detail.url.href !== link.href) {
            return
        }

        if (!this.#row) {
            sessionStorage.setItem(Leaderboard.#jumpKey, '1')
            return
        }

        event.preventDefault()
        this.#row.scrollIntoView({ behavior: Motion.scrollBehavior, block: 'center' })
    }
}
