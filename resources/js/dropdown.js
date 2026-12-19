import Position from './helpers/position'

document.addEventListener('alpine:init', () => {
    window.Alpine.data('dropdown', (autoPlacement = false) => ({
        open: false,
        autoPlacement,
        reposition: null,

        init() {
            this.$watch('open', (value) => {
                if (value && this.autoPlacement) {
                    this.$nextTick(() => {
                        this.place()
                        this.trackReposition()
                    })
                } else {
                    this.untrackReposition()
                }
            })
        },

        destroy() {
            this.untrackReposition()
        },

        toggle() {
            this.open = !this.open

            if (this.open) {
                window.dispatchEvent(new CustomEvent('menu-opened', { detail: { source: this.$root } }))
            }
        },

        place() {
            Position.placeDropdown(this.$refs.panel, this.$refs.trigger, { fixed: true })
        },

        trackReposition() {
            if (this.reposition) {
                return
            }

            let ticking = false
            this.reposition = () => {
                if (ticking) {
                    return
                }
                ticking = true
                requestAnimationFrame(() => {
                    this.place()
                    ticking = false
                })
            }

            window.addEventListener('scroll', this.reposition, { capture: true, passive: true })
            window.addEventListener('resize', this.reposition, { passive: true })
        },

        untrackReposition() {
            if (!this.reposition) {
                return
            }

            window.removeEventListener('scroll', this.reposition, { capture: true })
            window.removeEventListener('resize', this.reposition)
            this.reposition = null
        },

        closeUnless(event) {
            if (event.detail?.source !== this.$root) {
                this.open = false
            }
        },
    }))
})
