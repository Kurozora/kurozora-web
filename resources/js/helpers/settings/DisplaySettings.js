export default class DisplaySettings {
    #settings
    #revealedStage = null
    #checkedClasses = ['bg-tint', 'border-transparent', 'btn-text-tinted']
    #uncheckedClasses = ['border-primary', 'text-transparent']
    #themeNameClasses = ['text-tint', 'hover:underline']
    #lockedThemeNameClasses = ['text-secondary', 'pointer-events-none']
    #colorPatterns = {
        background: /--bg-primary-color:\s*([^;]+);/,
        cell: /--bg-secondary-color:\s*([^;]+);/,
        tint: /--tint-color:\s*([^;]+);/,
    }

    constructor(settings) {
        this.#settings = settings

        document.addEventListener('click', (event) => this.#onClick(event))
        document.addEventListener('change', (event) => this.#onChange(event))
        document.addEventListener('livewire:navigated', () => this.#renderPage())
        document.addEventListener('kurozora:settings-pane-loaded', () => this.#renderPage())
        window.addEventListener('appearance-changed', () => this.#render())
        window.addEventListener('theme-changed', () => this.#render())
    }

    #onClick(event) {
        const scheduleOption = event.target.closest('[data-appearance-schedule-option]')

        if (scheduleOption) {
            const schedule = scheduleOption.dataset.appearanceScheduleOption

            this.#settings.updateAppearance({ schedule })

            if (schedule === 'sunset') {
                this.#settings.locate()
            }
        }
    }

    #onChange(event) {
        const target = event.target

        if (target.matches('[data-appearance-dynamic]')) {
            this.#settings.updateAppearance({ dynamic: target.checked })

            if (target.checked) {
                this.#settings.locate()
            }
        } else if (target.matches('[data-appearance-automatic]')) {
            this.#settings.updateAppearance({ automatic: target.checked })
        } else if (target.matches('[data-appearance-true-black]')) {
            this.#settings.updateAppearance({ trueBlack: target.checked })
        } else if (target.matches('[data-large-titles]')) {
            this.#settings.setLargeTitles(target.checked)
        } else if (target.matches('[data-appearance-light-start]') && target.value) {
            this.#settings.updateAppearance({ lightStart: target.value })
        } else if (target.matches('[data-appearance-dark-start]') && target.value) {
            this.#settings.updateAppearance({ darkStart: target.value })
        }
    }

    #renderPage() {
        this.#revealedStage = null
        this.#render()
    }

    #render() {
        const appearance = this.#settings.appearance
        const activeSlot = this.#settings.activeSlot
        const usesTimeZone = appearance.coordinate?.source !== 'location'

        for (const container of document.querySelectorAll('[data-display-settings]')) {
            for (const option of container.querySelectorAll('[data-appearance-option]')) {
                const theme = this.#settings.slotTheme(option.dataset.appearanceOption)

                if (theme) {
                    option.querySelector('[data-appearance-theme-name]').textContent = theme.name ?? ''
                    this.#paintPreview(option.querySelector('[data-theme-preview]'), theme, appearance.trueBlack)
                }
            }

            const stageStarts = appearance.dynamic ? this.#settings.stageStarts() : {}

            for (const stage of container.querySelectorAll('[data-appearance-stage]')) {
                const start = stageStarts[stage.dataset.appearanceStage]

                this.#paintCheck(stage, (appearance.dynamic || appearance.automatic) && stage.dataset.appearanceStage === activeSlot)
                stage.closest('[data-appearance-option]').querySelector('[data-appearance-stage-start]').textContent = start ? this.#formatDate(start) : ''
            }

            const appearancePair = container.querySelector('[data-appearance-pair]')
            appearancePair.classList.toggle('hidden', appearance.dynamic)
            appearancePair.setAttribute('aria-disabled', String(!appearance.automatic))

            for (const option of appearancePair.querySelectorAll('[data-appearance-option]')) {
                this.#paintPairOption(option, appearance.automatic)
            }
            container.querySelector('[data-appearance-lineup]').classList.toggle('hidden', !appearance.dynamic)
            container.querySelector('[data-appearance-automatic-row]').classList.toggle('hidden', appearance.dynamic)
            container.querySelector('[data-appearance-dynamic]').checked = appearance.dynamic
            container.querySelector('[data-appearance-automatic]').checked = appearance.automatic
            container.querySelector('[data-appearance-true-black]').checked = appearance.trueBlack
            container.querySelector('[data-large-titles]').checked = this.#settings.largeTitles
            container.querySelector('[data-appearance-dynamic-location-footer]').classList.toggle('hidden', !appearance.dynamic || !usesTimeZone)

            const optionsRow = container.querySelector('[data-appearance-options]')
            optionsRow.classList.toggle('hidden', appearance.dynamic || !appearance.automatic)
            optionsRow.querySelector('[data-appearance-schedule-detail]').textContent = this.#scheduleDetail(optionsRow, appearance)

            const activeStage = appearance.dynamic ? container.querySelector(`[data-appearance-lineup] [data-appearance-option="${activeSlot}"]`) : null

            if (activeStage && this.#revealedStage !== activeSlot) {
                this.#revealedStage = activeSlot
                activeStage.scrollIntoView({ block: 'nearest', inline: 'center' })
            }
        }

        for (const container of document.querySelectorAll('[data-appearance-schedule]')) {
            for (const option of container.querySelectorAll('[data-appearance-schedule-option]')) {
                const isChecked = option.dataset.appearanceScheduleOption === appearance.schedule

                option.setAttribute('aria-checked', String(isChecked))
                option.querySelector('[data-appearance-schedule-check]').classList.toggle('invisible', !isChecked)
            }

            container.querySelector('[data-appearance-location-footer]').classList.toggle('hidden', appearance.schedule !== 'sunset' || !usesTimeZone)
            container.querySelector('[data-appearance-custom-schedule]').classList.toggle('hidden', appearance.schedule !== 'custom')
            container.querySelector('[data-appearance-light-start]').value = appearance.lightStart
            container.querySelector('[data-appearance-dark-start]').value = appearance.darkStart
        }
    }

    #paintCheck(button, isChecked) {
        button.setAttribute('aria-checked', String(isChecked))
        button.classList.remove(...(isChecked ? this.#uncheckedClasses : this.#checkedClasses))
        button.classList.add(...(isChecked ? this.#checkedClasses : this.#uncheckedClasses))
    }

    /**
     * Shows the given light or dark option as in use, or dims it and locks its theme.
     *
     * @param {HTMLElement} option
     * @param {boolean} isEnabled
     */
    #paintPairOption(option, isEnabled) {
        const themeName = option.querySelector('[data-appearance-theme-name]')

        option.querySelector('[data-theme-preview]').style.opacity = isEnabled ? '' : '0.5'
        themeName.classList.remove(...(isEnabled ? this.#lockedThemeNameClasses : this.#themeNameClasses))
        themeName.classList.add(...(isEnabled ? this.#themeNameClasses : this.#lockedThemeNameClasses))
        themeName.toggleAttribute('aria-disabled', !isEnabled)
        themeName.tabIndex = isEnabled ? 0 : -1
    }

    #scheduleDetail(optionsRow, appearance) {
        const isNighttime = this.#settings.isNighttime()

        switch (appearance.schedule) {
            case 'sunset':
                return isNighttime ? optionsRow.dataset.labelNightUntilSunrise : optionsRow.dataset.labelDayUntilSunset
            case 'custom':
                return isNighttime
                    ? optionsRow.dataset.labelNightUntil.replace(':x', this.#formatTime(appearance.lightStart))
                    : optionsRow.dataset.labelDayUntil.replace(':x', this.#formatTime(appearance.darkStart))
            default:
                return optionsRow.dataset.labelSystem
        }
    }

    #formatTime(time) {
        const [hours, minutes] = time.split(':').map(Number)
        const date = new Date()
        date.setHours(hours, minutes, 0, 0)

        return this.#formatDate(date)
    }

    #formatDate(date) {
        return new Intl.DateTimeFormat(document.documentElement.lang || undefined, { hour: 'numeric', minute: '2-digit' }).format(date)
    }

    #paintPreview(preview, theme, trueBlack) {
        const css = trueBlack && theme.blackCSS ? theme.blackCSS : theme.css

        for (const [name, pattern] of Object.entries(this.#colorPatterns)) {
            const color = css?.match(pattern)?.[1]?.trim()

            if (color) {
                preview.style.setProperty(`--preview-${name}`, color)
            }
        }
    }
}
