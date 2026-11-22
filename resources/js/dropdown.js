import Position from './helpers/position'

document.addEventListener('alpine:init', () => {
    window.Alpine.data('dropdown', (autoPlacement = false) => ({
        open: false,
        autoPlacement,
        toggle() {
            this.open = !this.open

            if (this.open) {
                window.dispatchEvent(new CustomEvent('menu-opened', { detail: { source: this.$root } }))
            }

            if (this.open && this.autoPlacement) {
                this.$nextTick(() => Position.placeDropdown(this.$refs.panel, this.$refs.trigger))
            }
        },

        closeUnless(event) {
            if (event.detail?.source !== this.$root) {
                this.open = false
            }
        },
    }))
})
