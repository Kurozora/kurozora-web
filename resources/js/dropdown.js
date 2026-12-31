import Position from './helpers/position'

document.addEventListener('alpine:init', () => {
    window.Alpine.data('dropdown', (autoPlacement = false) => ({
        open: false,
        autoPlacement,
        anchor: null,
        point: null,
        stopFollowing: null,

        init() {
            this.$watch('open', (isOpen) => {
                this.setExpanded(isOpen)

                if (isOpen) {
                    this.follow()
                } else {
                    this.unfollow()
                }
            })
        },

        destroy() {
            this.unfollow()
        },

        toggle() {
            if (this.$refs.trigger?.querySelector('button:disabled')) {
                return
            }

            this.open = !this.open

            if (this.open) {
                this.announce()
            }
        },

        openAt(anchor, point = null) {
            this.setExpanded(false)
            this.anchor = anchor
            this.point = point
            this.announce()

            if (this.open) {
                this.setExpanded(true)
                this.follow()
            }

            this.open = true
        },

        announce() {
            window.dispatchEvent(new CustomEvent('menu-opened', { detail: { source: this.$root } }))
        },

        setExpanded(isExpanded) {
            if (this.anchor?.hasAttribute('aria-expanded')) {
                this.anchor.setAttribute('aria-expanded', String(isExpanded))
            }
        },

        follow() {
            if (!this.autoPlacement) {
                return
            }

            this.$nextTick(() => {
                this.unfollow()

                if (this.open) {
                    this.stopFollowing = Position.follow(this.$refs.panel, this.anchor ?? this.$refs.trigger, this.point)
                }
            })
        },

        unfollow() {
            this.stopFollowing?.()
            this.stopFollowing = null
        },

        closeUnless(event) {
            if (event.detail?.source !== this.$root) {
                this.open = false
            }
        },

        closeFromOutside(event) {
            const isTrigger = this.point === null && this.anchor?.contains(event.target)

            if (!isTrigger) {
                this.open = false
            }
        },
    }))
})
