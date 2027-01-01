export default class LibrarySwiping {
    #pages
    #listeners = new AbortController()
    #lockDistance = 10
    #speedWindow = 100
    #wheelLockDistance = 4
    #wheelPause = 120
    #wheelTimer = null
    #lineHeight = 16
    #slowdownCount = 4

    /**
     * The finger on the pages.
     *
     * @type {?Object}
     */
    #finger = null

    /**
     * The movement of a trackpad since it last paused.
     *
     * @type {?Object}
     */
    #gesture = null

    /**
     * Whether the click that ends a swipe is ignored.
     *
     * @type {boolean}
     */
    #ignoresClick = false

    constructor(pages) {
        const { element } = pages
        const { signal } = this.#listeners

        this.#pages = pages

        element.addEventListener('pointerdown', (event) => this.#onPointerDown(event), { signal })
        element.addEventListener('pointermove', (event) => this.#onPointerMove(event), { signal })
        element.addEventListener('pointerup', (event) => this.#onPointerEnd(event, true), { signal })
        element.addEventListener('pointercancel', (event) => this.#onPointerEnd(event, false), { signal })
        element.addEventListener('click', (event) => this.#onClick(event), { capture: true, signal })
        element.addEventListener('wheel', (event) => this.#onWheel(event), { passive: false, signal })
        window.visualViewport?.addEventListener('resize', () => this.#renderZoom(), { signal })
        this.#renderZoom()
    }

    disconnect() {
        this.#listeners.abort()
        clearTimeout(this.#wheelTimer)
    }

    /**
     * Leaves moving around a zoomed page to the browser.
     */
    #renderZoom() {
        this.#pages.element.toggleAttribute('data-is-zoomed', this.#isZoomed)
    }

    get #isZoomed() {
        return (window.visualViewport?.scale ?? 1) > 1.01
    }

    /**
     * Returns the speed of the last movements in pixels per millisecond.
     *
     * @param {Object[]} samples
     * @param {number} now
     * @returns {number}
     */
    #speed(samples, now) {
        const recent = samples.filter(({ time }) => now - time <= this.#speedWindow)
        const duration = (recent.at(-1)?.time ?? 0) - (recent[0]?.time ?? 0)

        return duration > 0 ? recent.slice(1).reduce((sum, { distance }) => sum + distance, 0) / duration : 0
    }

    // MARK: - Touch
    #onPointerDown(event) {
        this.#ignoresClick = false

        if (this.#finger || event.pointerType === 'mouse' || !event.isPrimary || !this.#pages.isSwipeable || this.#isZoomed
            || event.target.closest('[data-library-header]')) {
            return
        }

        this.#finger = { id: event.pointerId, x: event.clientX, y: event.clientY, isSwiping: false, samples: [] }

        if (this.#pages.isMoving) {
            this.#beginSwipe()
        }
    }

    #beginSwipe() {
        this.#finger.isSwiping = true
        this.#pages.element.setPointerCapture(this.#finger.id)
        this.#pages.grab()
    }

    #onPointerMove(event) {
        const finger = this.#finger

        if (finger?.id !== event.pointerId) {
            return
        }

        if (!finger.isSwiping) {
            const distance = Math.abs(event.clientX - finger.x)

            if (distance < this.#lockDistance || distance < Math.abs(event.clientY - finger.y)) {
                return
            }

            finger.x = event.clientX
            this.#beginSwipe()
        }

        const previous = finger.samples.at(-1)?.x ?? finger.x

        finger.samples.push({ time: event.timeStamp, x: event.clientX, distance: previous - event.clientX })
        this.#pages.drag(finger.x - event.clientX)
    }

    #onPointerEnd(event, isLifted) {
        const finger = this.#finger

        if (finger?.id !== event.pointerId) {
            return
        }

        this.#finger = null

        if (finger.isSwiping) {
            this.#ignoresClick = isLifted
            this.#pages.release(isLifted ? this.#speed(finger.samples, event.timeStamp) : 0)
        }
    }

    #onClick(event) {
        if (this.#ignoresClick) {
            this.#ignoresClick = false
            event.preventDefault()
            event.stopPropagation()
        }
    }

    // MARK: - Trackpad
    #onWheel(event) {
        if (event.ctrlKey || this.#finger || !this.#pages.isSwipeable || this.#isZoomed) {
            return
        }

        const scale = [1, this.#lineHeight, window.innerWidth][event.deltaMode]

        if (!this.#gesture || event.timeStamp - this.#gesture.time > this.#wheelPause) {
            this.#gesture = this.#newGesture()
        }

        this.#gesture.time = event.timeStamp
        this.#follow(event, event.deltaX * scale, event.deltaY * scale)
    }

    #newGesture(time = 0) {
        return { phase: 'waiting', x: 0, y: 0, time, size: 0, lowest: Infinity, slowdowns: 0, strays: 0, samples: [] }
    }

    #follow(event, x, y) {
        if (this.#gesture.phase === 'scrolling') {
            this.#watchForSwipe(x, y)
        } else if (this.#gesture.phase === 'coasting') {
            this.#watchForNewSwipe(x)
        }

        const gesture = this.#gesture

        if (gesture.phase === 'waiting') {
            gesture.x += x
            gesture.y += y

            if (Math.abs(gesture.x) <= Math.abs(gesture.y)) {
                gesture.phase = Math.abs(gesture.y) > this.#lockDistance ? 'scrolling' : 'waiting'
                return
            }

            if (Math.abs(gesture.x) >= this.#wheelLockDistance) {
                gesture.phase = 'swiping'
                this.#pages.grab()
                x = gesture.x
                gesture.x = 0
            }
        }

        if (gesture.phase === 'scrolling') {
            return
        }

        if (event.cancelable) {
            event.preventDefault()
        }

        if (gesture.phase === 'swiping') {
            this.#swipe(x, event.timeStamp)
        }
    }

    /**
     * Notices a swipe that starts while scrolling still fades out.
     *
     * @param {number} x
     * @param {number} y
     */
    #watchForSwipe(x, y) {
        const gesture = this.#gesture

        gesture.strays = Math.abs(x) > 2 * Math.abs(y) && Math.abs(x) > 2 ? gesture.strays + 1 : 0

        if (gesture.strays > 2) {
            this.#gesture = this.#newGesture(gesture.time)
        }
    }

    /**
     * Notices a swipe that starts while the last one still fades out.
     *
     * @param {number} x
     */
    #watchForNewSwipe(x) {
        const gesture = this.#gesture
        const size = Math.abs(x)

        gesture.strays = size > gesture.size && size > gesture.lowest * 1.5 + 6 ? gesture.strays + 1 : 0
        gesture.lowest = Math.min(gesture.lowest, size)
        gesture.size = size

        if (gesture.strays > 1) {
            this.#gesture = this.#newGesture(gesture.time)
        }
    }

    #swipe(x, time) {
        const gesture = this.#gesture
        const size = Math.abs(x)

        if (size !== gesture.size) {
            gesture.slowdowns = size < gesture.size ? gesture.slowdowns + 1 : 0
        }

        gesture.x += x
        gesture.size = size
        gesture.samples.push({ time, distance: x })
        this.#pages.drag(gesture.x)
        clearTimeout(this.#wheelTimer)

        if (gesture.slowdowns >= this.#slowdownCount || Math.abs(gesture.x) >= this.#pages.element.clientWidth) {
            this.#endSwipe(this.#speed(gesture.samples, time))
        } else {
            this.#wheelTimer = setTimeout(() => this.#endSwipe(0), this.#wheelPause)
        }
    }

    #endSwipe(speed) {
        const gesture = this.#gesture

        if (gesture.phase === 'swiping') {
            gesture.phase = 'coasting'
            gesture.lowest = gesture.size
            this.#pages.release(speed)
        }
    }
}
