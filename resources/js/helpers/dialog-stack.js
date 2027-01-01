/**
 * Knows which dialogs are open and which button opened them.
 */
export default class DialogStack {
    static #openDialogs = []
    static #lastTrigger = null
    static #pressedElement = null

    /**
     * Whether any dialog is open.
     *
     * @returns {boolean}
     */
    static get isOpen() {
        return document.body.hasAttribute('data-dialog-open')
    }

    /**
     * Starts watching for the presses and keys that open and close dialogs.
     */
    static listen() {
        window.addEventListener('pointerdown', (event) => this.#onPointerDown(event), { capture: true, passive: true })
        window.addEventListener('mousedown', (event) => this.#onMouseDown(event), { capture: true })
        window.addEventListener('click', (event) => this.#onClick(event), { capture: true })
        window.addEventListener('keydown', (event) => this.#onKeyDown(event), { capture: true })
        document.addEventListener('livewire:navigated', () => {
            this.#lastTrigger = null
        })
    }

    /**
     * Adds a dialog on top of the open ones.
     *
     * @param {{panel: HTMLElement, trigger: ?Object, close: Function}} dialog
     */
    static add(dialog) {
        this.#openDialogs.push(dialog)
        this.#sync()
    }

    /**
     * Removes a closed dialog.
     *
     * @param {Object} dialog
     */
    static remove(dialog) {
        this.#openDialogs = this.#openDialogs.filter((openDialog) => openDialog !== dialog)
        this.#sync()
    }

    /**
     * The button that was pressed last.
     *
     * @returns {?{element: HTMLElement, getBoundingClientRect: () => DOMRect}}
     */
    static get trigger() {
        return this.#lastTrigger
    }

    static #sync() {
        document.body.toggleAttribute('data-dialog-open', this.#openDialogs.length > 0)
    }

    static #onPointerDown(event) {
        this.#pressedElement = event.target
    }

    /**
     * Keeps a press outside an open dialog from following the link under it.
     *
     * @param {MouseEvent} event
     */
    static #onMouseDown(event) {
        const dialog = this.#openDialogs.at(-1)

        if (dialog && event.isTrusted && !event.composedPath().includes(dialog.panel)) {
            event.stopImmediatePropagation()
        }
    }

    static #onClick(event) {
        const dialog = this.#openDialogs.at(-1)
        const isInside = !dialog || dialog.panel.contains(this.#pressedElement) || event.composedPath().includes(dialog.panel)

        if (isInside || !event.isTrusted) {
            this.#remember(event.target)
            return
        }

        // Pressing outside only closes the dialog.
        event.preventDefault()
        event.stopImmediatePropagation()
        this.remove(dialog)
        dialog.close()
    }

    static #onKeyDown(event) {
        if (event.key === 'Enter' || event.key === ' ') {
            this.#remember(event.target)
        } else if (event.key.length === 1) {
            // A dialog opened with a shortcut has no button to open beside.
            this.#lastTrigger = null
        }

        if (event.key !== 'Escape' || event.isComposing || this.#openDialogs.length === 0) {
            return
        }

        const dialog = this.#openDialogs.at(-1)
        const menu = [...dialog.panel.querySelectorAll('[data-dropdown-surface]')].find((surface) => surface.offsetParent !== null)

        event.stopImmediatePropagation()

        if (menu) {
            window.dispatchEvent(new CustomEvent('menu-opened'))
            window.Alpine.$data(menu).$refs.trigger?.querySelector('button')?.focus({ preventScroll: true })
            return
        }

        this.remove(dialog)
        dialog.close()
    }

    /**
     * Remembers what was pressed, or the button of the menu it's in.
     *
     * @param {EventTarget} target
     */
    static #remember(target) {
        if (!(target instanceof Element)) {
            return
        }

        const pressed = target.closest('button, a, input, textarea, select, label, summary, [role="button"], [role="menuitem"]')
        const surface = target.closest('[data-dropdown-surface]')
        const menu = surface ? window.Alpine.$data(surface) : null
        const element = menu?.anchor ?? menu?.$refs?.trigger ?? pressed

        this.#lastTrigger = element ? this.follow(element, menu?.anchor ? menu.point : null) : null
    }

    /**
     * Follows an element and stays at its last position once it's gone.
     *
     * @param {HTMLElement} element
     * @param {?{x: number, y: number}} point
     *
     * @returns {{element: HTMLElement, getBoundingClientRect: () => DOMRect}}
     */
    static follow(element, point = null) {
        const start = element.getBoundingClientRect()
        let last = point ? new DOMRect(point.x, point.y, 0, 0) : start

        return {
            element,
            getBoundingClientRect: () => {
                const current = element.getBoundingClientRect()

                if (element.isConnected && current.width > 0) {
                    last = point ? new DOMRect(current.left + point.x - start.left, current.top + point.y - start.top, 0, 0) : current
                }

                return last
            },
        }
    }
}
