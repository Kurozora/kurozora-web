export default class Position {
    /**
     * Whether the document is laid out right-to-left.
     *
     * @returns {boolean}
     */
    static isRTL() {
        return (document.documentElement.getAttribute('dir') || getComputedStyle(document.documentElement).direction) === 'rtl'
    }

    /**
     * Resolves which way a floating panel should open to stay within the viewport.
     *
     * @param {DOMRect} anchor - the triggering element's rectangle
     * @param {{width: number, height: number}} panel - the floating panel's size
     * @param {{rtl?: boolean}} [options]
     *
     * @returns {{x: 'left'|'right', y: 'up'|'down'}}
     */
    static resolveOpenDirection(anchor, panel, { rtl = false } = {}) {
        const viewportWidth = window.innerWidth
        const viewportHeight = window.innerHeight

        const y = (anchor.top + anchor.bottom) / 2 > viewportHeight / 2 ? 'up' : 'down'

        const spaceRight = viewportWidth - anchor.right
        const spaceLeft = anchor.left
        let x = rtl ? 'left' : 'right'

        if (x === 'right' && spaceRight < panel.width && spaceLeft > spaceRight) {
            x = 'left'
        } else if (x === 'left' && spaceLeft < panel.width && spaceRight > spaceLeft) {
            x = 'right'
        }

        return { x, y }
    }

    /**
     * The box a fixed panel's offsets are measured from.
     *
     * @param {HTMLElement} panel - the fixed panel
     *
     * @returns {{top: number, left: number, right: number, bottom: number}}
     */
    static fixedContainer(panel) {
        const containingProperties = ['transform', 'translate', 'scale', 'rotate', 'perspective', 'filter', 'backdropFilter', 'webkitBackdropFilter']

        for (let element = panel.parentElement; element && element !== document.documentElement; element = element.parentElement) {
            const style = getComputedStyle(element)
            const isContainer = containingProperties.some((property) => style[property] && style[property] !== 'none')
                || /paint|layout|strict|content/.test(style.contain)
                || (style.containerType && style.containerType !== 'normal')
                || /transform|perspective|filter/.test(style.willChange)

            if (isContainer) {
                const rect = element.getBoundingClientRect()
                const top = rect.top + element.clientTop
                const left = rect.left + element.clientLeft

                return { top, left, right: left + element.clientWidth, bottom: top + element.clientHeight }
            }
        }

        return { top: 0, left: 0, right: window.innerWidth, bottom: window.innerHeight }
    }

    /**
     * Anchors a dropdown panel beside its trigger, kept within the viewport.
     *
     * @param {HTMLElement} panel - the dropdown panel
     * @param {HTMLElement} trigger - the element the panel is anchored to
     * @param {Object} [options]
     * @param {boolean} [options.fixed]
     */
    static placeDropdown(panel, trigger, { fixed = false } = {}) {
        if (!panel || !trigger) {
            return
        }

        panel.style.top = panel.style.bottom = panel.style.left = panel.style.right = panel.style.marginTop = panel.style.marginBottom = ''

        const anchor = trigger.getBoundingClientRect()
        const container = fixed ? Position.fixedContainer(panel) : null
        const width = panel.getBoundingClientRect().width
        const margin = 8

        const openUp = (anchor.top + anchor.bottom) / 2 > window.innerHeight / 2
        if (openUp) {
            panel.style.top = 'auto'
            panel.style.bottom = container ? `${container.bottom - anchor.top}px` : '100%'
            panel.style.marginTop = '0'
            panel.style.marginBottom = '0.5rem'
        } else {
            panel.style.bottom = 'auto'
            panel.style.top = container ? `${anchor.bottom - container.top}px` : '100%'
            panel.style.marginBottom = '0'
            panel.style.marginTop = '0.5rem'
        }

        const fitsExtendingRight = anchor.left + width <= window.innerWidth - margin
        const fitsExtendingLeft = anchor.right - width >= margin
        let alignLeft = !Position.isRTL()

        if (alignLeft && !fitsExtendingRight && fitsExtendingLeft) {
            alignLeft = false
        } else if (!alignLeft && !fitsExtendingLeft && fitsExtendingRight) {
            alignLeft = true
        }

        if (alignLeft) {
            panel.style.left = container ? `${anchor.left - container.left}px` : '0'
            panel.style.right = 'auto'
        } else {
            panel.style.right = container ? `${container.right - anchor.right}px` : '0'
            panel.style.left = 'auto'
        }

        panel.style.transformOrigin = `${openUp ? 'bottom' : 'top'} ${alignLeft ? 'left' : 'right'}`
    }

    /**
     * Opens a fixed panel below or above its trigger, or in the middle without one.
     *
     * @param {HTMLElement} panel - the fixed panel
     * @param {?{element: HTMLElement, getBoundingClientRect: () => DOMRect}} trigger - what the panel opens beside
     * @param {Object} [options]
     * @param {?HTMLElement} [options.below] - the page header the panel stays clear of
     * @param {?number} [options.maxHeight] - the tallest a panel that never covers its trigger gets
     */
    static placePanel(panel, trigger, { below = null, maxHeight = null } = {}) {
        const margin = 8
        const viewportWidth = document.documentElement.clientWidth
        const isInHeader = trigger !== null && below !== null && below.contains(trigger.element)
        const headerBottom = below === null || isInHeader ? 0 : Math.max(0, below.getBoundingClientRect().bottom)
        const highestTop = headerBottom + margin
        const lowestBottom = window.innerHeight - margin

        panel.style.right = panel.style.bottom = 'auto'
        panel.style.maxHeight = `${lowestBottom - highestTop}px`

        if (trigger !== null && maxHeight !== null) {
            const { top, bottom } = trigger.getBoundingClientRect()
            const roomBelow = lowestBottom - bottom - margin
            const roomAbove = top - margin - highestTop
            const room = roomBelow >= maxHeight ? roomBelow : Math.max(roomBelow, roomAbove)

            panel.style.maxHeight = `${Math.min(maxHeight, room)}px`
        }

        const width = panel.offsetWidth
        const height = panel.offsetHeight

        if (trigger === null) {
            panel.style.left = `${(viewportWidth - width) / 2}px`
            panel.style.top = `${Math.max(highestTop, (window.innerHeight - height) / 2)}px`
            panel.style.transformOrigin = 'center'

            return
        }

        const anchor = trigger.getBoundingClientRect()
        const lower = anchor.bottom + margin
        const upper = anchor.top - margin - height
        const opensDown = lower + height <= lowestBottom
        const opensUp = !opensDown && upper >= highestTop
        const alignsLeft = Position.isRTL() ? anchor.right - width < margin : anchor.left + width <= viewportWidth - margin
        const left = alignsLeft ? anchor.left : anchor.right - width

        panel.style.left = `${Math.max(margin, Math.min(left, viewportWidth - width - margin))}px`
        panel.style.top = `${opensDown ? lower : opensUp ? upper : Math.max(highestTop, lowestBottom - height)}px`
        panel.style.transformOrigin = `${opensUp ? 'bottom' : 'top'} ${alignsLeft ? 'left' : 'right'}`
    }

    /**
     * Keeps a fixed panel beside its trigger while the page scrolls or resizes.
     *
     * @param {HTMLElement} panel - the fixed panel
     * @param {HTMLElement} trigger - the element the panel is anchored to
     * @param {?{x: number, y: number}} [point] - the point in the trigger the panel opens at
     *
     * @returns {() => void} the action that stops following the trigger
     */
    static follow(panel, trigger, point = null) {
        const start = trigger.getBoundingClientRect()
        const anchor = point === null ? trigger : {
            getBoundingClientRect: () => {
                const { left, top } = trigger.getBoundingClientRect()

                return new DOMRect(left + point.x - start.left, top + point.y - start.top)
            },
        }
        const controller = new AbortController()
        let frame = null

        const reposition = () => {
            frame ??= requestAnimationFrame(() => {
                frame = null

                if (trigger.isConnected) {
                    Position.placeDropdown(panel, anchor, { fixed: true })
                }
            })
        }

        window.addEventListener('scroll', reposition, { capture: true, passive: true, signal: controller.signal })
        window.addEventListener('resize', reposition, { passive: true, signal: controller.signal })
        Position.placeDropdown(panel, anchor, { fixed: true })

        return () => {
            controller.abort()
            cancelAnimationFrame(frame)
        }
    }
}
