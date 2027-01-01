import DialogStack from './helpers/dialog-stack'
import Position from './helpers/position'

DialogStack.listen()

document.addEventListener('alpine:init', () => {
    window.Alpine.data('dialogModal', ({ show, isPopover = false, isCentered = false, fitsContent = false, findAnchor = () => null }) => ({
        show,
        isPopover,
        isCentered,
        sheetTop: fitsContent ? 'auto' : 'calc(env(safe-area-inset-top, 0px) + 2.5rem)',
        popoverHeight: 560,
        isSheet: window.matchMedia('(max-width: 639px)').matches,
        entry: null,
        offset: { left: 0, top: 0 },
        passesHeader: false,
        controller: null,
        observer: null,

        init() {
            this.$watch('show', (isShown) => isShown ? this.present() : this.dismiss())

            if (this.show) {
                this.present()
            }
        },

        destroy() {
            this.dismiss()
        },

        present() {
            if (this.entry !== null) {
                return
            }

            const panel = this.$refs.dialogPanel
            const anchor = findAnchor()

            this.entry = {
                panel,
                trigger: anchor ? DialogStack.follow(anchor) : DialogStack.trigger,
                close: () => {
                    this.show = false
                },
            }
            DialogStack.add(this.entry)

            this.controller = new AbortController()

            const { signal } = this.controller
            const follow = () => this.follow()

            window.addEventListener('scroll', follow, { capture: true, passive: true, signal })
            window.addEventListener('resize', () => this.place(), { passive: true, signal })

            this.observer = new ResizeObserver(() => requestAnimationFrame(() => this.place()))
            this.observer.observe(panel)
            this.updatePresentation()
        },

        dismiss() {
            if (this.entry === null) {
                return
            }

            const { panel, trigger } = this.entry
            const hadFocus = panel.contains(document.activeElement)

            DialogStack.remove(this.entry)
            this.controller.abort()
            this.observer.disconnect()
            this.entry = null
            document.body.classList.remove('overflow-y-hidden')
            this.raiseHeader(false)

            if (hadFocus) {
                trigger?.element.focus?.({ preventScroll: true })
            }
        },

        moveFocus(step) {
            const selector = 'a, button, input:not([type="hidden"]), textarea, select, details, [tabindex]:not([tabindex="-1"])'
            const elements = [...this.$refs.dialogPanel.querySelectorAll(selector)]
                .filter((element) => !element.disabled && element.offsetParent !== null)
            const index = elements.indexOf(document.activeElement)
            const next = index === -1 && step < 0 ? elements.length - 1 : (index + step + elements.length) % elements.length

            elements[next]?.focus()
        },

        updatePresentation() {
            this.isSheet = window.matchMedia('(max-width: 639px)').matches
            document.body.classList.toggle('overflow-y-hidden', this.isSheet)
            this.raiseHeader(this.isSheet)

            if (this.isSheet && this.isPopover) {
                this.$refs.dialogPanel.style.top = this.sheetTop
            }
        },

        /**
         * Lifts the page header holding the dialog above the navigation.
         *
         * @param {boolean} isRaised
         */
        raiseHeader(isRaised) {
            const header = this.$root.closest('[data-page-header]')

            if (header) {
                header.style.zIndex = isRaised ? getComputedStyle(this.$root).zIndex : ''
            }
        },

        place() {
            const panel = this.entry?.panel

            if (!panel?.offsetWidth) {
                return
            }

            this.updatePresentation()

            if (!panel.contains(document.activeElement)) {
                panel.focus({ preventScroll: true })
            }

            if (this.isSheet) {
                panel.style.left = panel.style.right = panel.style.bottom = panel.style.maxHeight = panel.style.transformOrigin = panel.style.clipPath = ''
                panel.style.top = this.isPopover ? this.sheetTop : ''

                return
            }

            if (this.isCentered) {
                Position.placePanel(panel, null)

                return
            }

            Position.placePanel(panel, this.entry.trigger, {
                below: document.querySelector('[data-page-header]:not([hidden] *)'),
                maxHeight: this.isPopover ? this.popoverHeight : null,
            })
            this.passesHeader = !this.isAbovePage()
            this.rememberOffset()
            this.clip()
        },

        follow() {
            const { panel, trigger } = this.entry ?? {}

            if (!trigger || this.isSheet || this.isCentered || !panel.offsetWidth) {
                return
            }

            const { left, top } = trigger.getBoundingClientRect()

            panel.style.left = `${left + this.offset.left}px`
            panel.style.top = `${top + this.offset.top}px`
            this.clip()
        },

        clip() {
            const { panel } = this.entry
            const header = this.passesHeader ? document.querySelector('[data-page-header]:not([hidden] *)') : null
            const covered = header ? header.getBoundingClientRect().bottom - parseFloat(panel.style.top) : 0

            // The dialog passes beneath the page header, and its shadow stays visible.
            panel.style.clipPath = covered > 0 ? `inset(${covered}px -3rem -3rem -3rem)` : ''
        },

        rememberOffset() {
            const { panel, trigger } = this.entry

            if (trigger) {
                const { left, top } = trigger.getBoundingClientRect()

                this.offset = { left: parseFloat(panel.style.left) - left, top: parseFloat(panel.style.top) - top }
            }
        },

        isAbovePage() {
            if (!this.entry.trigger) {
                return true
            }

            for (let element = this.entry.trigger.element; element && element !== document.body; element = element.parentElement) {
                if (['fixed', 'sticky'].includes(getComputedStyle(element).position)) {
                    return true
                }
            }

            return false
        },
    }))
})
