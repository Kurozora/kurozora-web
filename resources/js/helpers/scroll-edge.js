// scroll-edge.js

export default class ScrollEdge {
    #topBarSelector = '[data-scroll-edge-bar="top"]'
    #scrollers = new WeakMap()

    constructor() {
        document.addEventListener('scroll', (event) => this.#update(event.target), { capture: true, passive: true })
        document.addEventListener('livewire:navigated', () => this.#update())
        document.addEventListener('kurozora:settings-pane-loaded', () => this.#update())
        window.addEventListener('scroll-edge-effect-changed', () => this.#update())
    }

    /**
     * Marks the top bars that have content scrolled behind them.
     *
     * @param {?(Document|HTMLElement)} target
     */
    #update(target = null) {
        if (!document.documentElement.hasAttribute('data-scroll-edge-effect')) {
            return
        }

        const changedScroller = target === document ? document.scrollingElement : target

        for (const bar of document.querySelectorAll(this.#topBarSelector)) {
            if (bar.offsetParent === null) {
                continue
            }

            const scroller = this.#scroller(bar)

            if (changedScroller === null || scroller === changedScroller) {
                bar.toggleAttribute('data-content-behind', scroller.scrollTop > 0)
            }
        }
    }

    /**
     * Returns the element whose content scrolls behind the given bar.
     *
     * @param {HTMLElement} bar
     * @returns {HTMLElement}
     */
    #scroller(bar) {
        if (!this.#scrollers.has(bar)) {
            this.#scrollers.set(bar, this.#findScroller(bar))
        }

        return this.#scrollers.get(bar)
    }

    #findScroller(bar) {
        for (let element = bar.parentElement; element && element !== document.body; element = element.parentElement) {
            const scroller = [element, ...element.children].find((candidate) => ['auto', 'scroll'].includes(getComputedStyle(candidate).overflowY))

            if (scroller) {
                return scroller
            }
        }

        return document.scrollingElement
    }
}
