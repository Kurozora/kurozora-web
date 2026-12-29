import { buildThemeCSS } from './helpers/theme-creator'

document.addEventListener('alpine:init', () => {
    const Alpine = window.Alpine

    Alpine.data('themeCreatorToolbar', function (defaults) {
        return {
            active: this.$persist(false).as('themeCreatorActive'),
            expanded: this.$persist(false).as('themeCreatorExpanded'),
            editingId: this.$persist(null).as('themeCreatorEditingId'),
            name: this.$persist('').as('themeCreatorName'),
            colors: this.$persist(defaults.colors).as('themeCreatorColors'),
            statusBarStyle: this.$persist(defaults.statusBarStyle).as('themeCreatorStatusBarStyle'),
            visualEffectView: this.$persist(defaults.visualEffectView).as('themeCreatorVisualEffectView'),
            fieldLabels: defaults.fieldLabels,
            selectedField: null,
            saving: false,

            init() {
                window.addEventListener('theme-creator-open', (event) => this.open(event.detail))
            },

            /**
             * Opens the editor for the given custom theme, or for a new one when none is given.
             */
            open(theme = null) {
                this.active = true
                this.expanded = true
                this.selectedField = null
                this.editingId = theme?.id ?? null
                this.name = theme?.name ?? ''
                this.colors = theme?.colors ?? { ...defaults.colors }
                this.statusBarStyle = theme?.statusBarStyle ?? defaults.statusBarStyle
                this.visualEffectView = theme?.visualEffectView ?? defaults.visualEffectView
                this.preview()
            },

            close() {
                this.active = false
                this.selectedField = null
                window.settings.stopPreview()
            },

            preview() {
                window.settings.previewTheme(buildThemeCSS(this.colors, this.statusBarStyle))
            },

            pickColor(field) {
                this.selectedField = field
            },

            closePicker() {
                this.selectedField = null
            },

            /**
             * The 6-digit hex a native color input understands.
             */
            get nativeColor() {
                return (this.colors[this.selectedField] ?? '#000000').slice(0, 7)
            },

            setColor(field, value) {
                this.colors[field] = value
                this.preview()
            },

            setColorFromNative(hex6) {
                const current = this.colors[this.selectedField] ?? ''
                const alpha = current.length === 9 ? current.slice(7) : ''

                this.setColor(this.selectedField, hex6 + alpha)
            },

            setStatusBarStyle(value) {
                this.statusBarStyle = value
                this.preview()
            },

            setVisualEffectView(value) {
                this.visualEffectView = value
            },

            async save() {
                this.saving = true

                try {
                    const method = this.editingId ? 'PUT' : 'POST'
                    const url = this.editingId ? `${defaults.updateUrlBase}/${this.editingId}` : defaults.storeUrl

                    const response = await fetch(url, {
                        method,
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        },
                        body: JSON.stringify({
                            name: this.name,
                            ...this.colors,
                            ui_status_bar_style: this.statusBarStyle,
                            ui_visual_effect_view: this.visualEffectView,
                        }),
                    })

                    if (!response.ok) {
                        return
                    }

                    this.active = false
                    window.location.reload()
                } finally {
                    this.saving = false
                }
            },

            async remove() {
                if (!this.editingId) {
                    return
                }

                this.saving = true

                try {
                    const response = await fetch(`${defaults.updateUrlBase}/${this.editingId}`, {
                        method: 'DELETE',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        },
                    })

                    if (!response.ok) {
                        return
                    }

                    this.active = false
                    window.settings.stopPreview()
                    window.location.reload()
                } finally {
                    this.saving = false
                }
            },
        }
    })

    Alpine.data('personalThemeButton', ({ id, name, css, slot, embed, isCurrent }) => ({
        isCurrent,

        async use() {
            if (embed !== null) {
                window.Livewire.dispatch('theme-get', { id, slot, embed })
                return
            }

            if (slot === null && !(await window.settings.confirmThemeUse(id, name))) {
                return
            }

            window.settings.useTheme({ id, name, css }, slot)
        },

        sync({ id: themeID, embed: themeEmbed = null }) {
            if (embed !== null && themeEmbed === embed) {
                this.isCurrent = themeID === id
            }
        },
    }))
})
