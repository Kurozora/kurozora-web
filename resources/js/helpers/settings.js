import ThemeManager from './settings/ThemeManager.js'
import AppIconEvents from './settings/AppIconEvents.js'
import AppIconManager from './settings/AppIconManager.js'
import AppearanceManager from './settings/AppearanceManager.js'

export default class KSettings {
    #localStorageKey
    #slotThemesKey = 'slotThemes'
    #defaultThemeID = 'kurozora'
    #defaultSlotThemeIDs = {
        light: 'day',
        dark: 'night',
        dawn: 'sakura',
        morning: 'sky',
        midday: 'day',
        afternoon: 'grass',
        goldenHour: 'straw',
        dusk: 'kurozora',
        night: 'night',
    }
    #appearanceSlots = ['light', 'dark']
    #dynamicSlots = ['dawn', 'morning', 'midday', 'afternoon', 'goldenHour', 'dusk', 'night']
    #themeManager
    #appIconManager
    #appearanceManager
    #settingsData
    #reducedMotionQuery = window.matchMedia('(prefers-reduced-motion: reduce)')
    #pendingThemeUse = null
    #animatesThemeChanges = false

    selectedAppIcon

    constructor() {
        this.#localStorageKey = 'settings'
        this.#themeManager = new ThemeManager()
        this.#appIconManager = new AppIconManager()
        this.#settingsData = this.#loadSettings()
        this.#appearanceManager = new AppearanceManager(this)

        // Listen for relevant events
        document.addEventListener('livewire:init', () => {
            Livewire.on('app-icon-changed', (event) => {
                this.#applyAppIcon(event.appIcon)
                this.save(this.#appIconManager.localStorageKey, event.appIcon)
            });

            Livewire.on('theme-download', (event) => {
                this.useTheme(event.theme, event.slot ?? null)
            });
        });

        document.addEventListener('livewire:navigated', () => {
            if (this.#settingsData.appIcon) {
                this.#applyAppIcon(this.#settingsData.appIcon)
            }

            this.#applyRootAttributes()
            this.#onDefaultThemesListed()
        })

        document.addEventListener('kurozora:settings-pane-loaded', () => this.#onDefaultThemesListed())
        document.addEventListener('click', (event) => this.#onClick(event))

        this.#refreshDefaultThemes()

        // Apply stored settings
        if (this.#settingsData.theme) {
            this.#applyTheme(this.#settingsData.theme)
        }
        if (this.#settingsData.appIcon) {
            this.#applyAppIcon(this.#settingsData.appIcon)
        }

        this.#applyRootAttributes()
        this.#reducedMotionQuery.addEventListener('change', () => this.#onReduceMotionChanged())
        this.#appearanceManager.check()
        this.#animatesThemeChanges = true
    }

    // MARK: - Encryption/Decryption
    #encryptData(data) {
        const bytes = new TextEncoder().encode(JSON.stringify(data))
        return btoa(Array.from(bytes, (byte) => String.fromCharCode(byte)).join(''))
    }

    #decryptData(data) {
        try {
            const binary = atob(data)
            return JSON.parse(new TextDecoder().decode(Uint8Array.from(binary, (character) => character.charCodeAt(0))))
        } catch {
            try {
                return JSON.parse(atob(data))
            } catch {
                return {}
            }
        }
    }

    // MARK: - Storage
    #defaultSettingsData() {
        let defaultSettings = {}
        defaultSettings[this.#appIconManager.localStorageKey] = {
            name: 'Kurozora',
            url: null
        }
        return defaultSettings
    }

    #loadSettings() {
        const storedSettings = localStorage.getItem(this.#localStorageKey)
        const settingsData = storedSettings ? this.#decryptData(storedSettings) : this.#defaultSettingsData()
        const appIconKey = this.#appIconManager.localStorageKey

        if (settingsData[appIconKey]) {
            settingsData[appIconKey] = this.#migratedAppIcon(settingsData[appIconKey])
        }

        return settingsData
    }

    /**
     * Points an app icon picked before app icons moved to `images/app-icons` at its new address.
     *
     * @param {object} appIcon
     * @returns {object}
     */
    #migratedAppIcon(appIcon) {
        if (typeof appIcon.url !== 'string') {
            return appIcon
        }

        return { ...appIcon, url: appIcon.url.replace(/^\/?images\/icons\//, '/images/app-icons/') }
    }

    save(key, value) {
        this.#settingsData[key] = value
        localStorage.setItem(this.#localStorageKey, this.#encryptData(this.#settingsData))
    }

    value(key) {
        return this.#settingsData[key]
    }

    // MARK: - Appearance
    /**
     * The appearance settings.
     *
     * @returns {object}
     */
    get appearance() {
        return this.#appearanceManager.state
    }

    /**
     * The slot whose theme is in use.
     *
     * @returns {string}
     */
    get activeSlot() {
        return this.#appearanceManager.activeSlot
    }

    /**
     * Returns whether the selected schedule is currently in nighttime.
     *
     * @returns {boolean}
     */
    isNighttime() {
        return this.#appearanceManager.isNighttime()
    }

    /**
     * Saves the given appearance settings.
     *
     * @param {object} changes
     */
    updateAppearance(changes) {
        const slots = [
            ...(changes.automatic ? this.#appearanceSlots : []),
            ...(changes.dynamic ? this.#dynamicSlots : []),
        ]

        for (const slot of slots) {
            this.#storeSlotTheme(slot)
        }

        this.#appearanceManager.update(changes)

        if ('trueBlack' in changes && this.#settingsData.theme) {
            this.#applyTheme(this.#settingsData.theme)
        }
    }

    /**
     * Finds the coordinate used for the sun.
     *
     * @returns {Promise<void>}
     */
    locate() {
        return this.#appearanceManager.locate()
    }

    /**
     * Returns when each Dynamic stage starts today.
     *
     * @returns {Object<string, Date>}
     */
    stageStarts() {
        return this.#appearanceManager.stageStarts()
    }

    /**
     * Applies the theme of the given slot.
     *
     * @param {string} slot
     */
    applySlot(slot) {
        const theme = this.#storeSlotTheme(slot)

        if (theme && theme.id !== this.themeID()) {
            this.#applyTheme(theme)
            this.save(this.#themeManager.localStorageKey, theme)
            window.dispatchEvent(new CustomEvent('theme-changed', { detail: { id: theme.id, slot: null } }))
        }
    }

    // MARK: - Themes
    /**
     * Returns the identifier of the theme in use, or of the given slot's theme.
     *
     * @param {?string} slot
     * @returns {string}
     */
    themeID(slot = null) {
        if (slot !== null) {
            return String(this.slotTheme(slot)?.id ?? this.#defaultSlotThemeIDs[slot])
        }

        return String(this.#settingsData.theme?.id ?? this.#defaultThemeID)
    }

    /**
     * Returns the theme of the given slot.
     *
     * @param {string} slot
     * @returns {?object}
     */
    slotTheme(slot) {
        return this.#settingsData[this.#slotThemesKey]?.[slot] ?? this.defaultTheme(this.#defaultSlotThemeIDs[slot])
    }

    /**
     * Returns the default theme with the given identifier when the page lists the default themes.
     *
     * @param {string} id
     * @returns {?object}
     */
    defaultTheme(id) {
        const element = document.querySelector('[data-default-themes]')

        if (!element) {
            return null
        }

        return JSON.parse(element.textContent).find((theme) => theme.id === String(id)) ?? null
    }

    /**
     * Shows the given CSS without saving it as the theme in use.
     *
     * @param {string} css
     */
    previewTheme(css) {
        this.#themeManager.apply({ css }, true)
    }

    /**
     * Shows the theme in use again, after previewing another one.
     */
    stopPreview() {
        if (this.#settingsData.theme) {
            this.#applyTheme(this.#settingsData.theme)
        } else {
            this.#themeManager.reset()
        }
    }

    /**
     * Uses the given theme for a slot, or as the theme in use.
     *
     * @param {object} theme
     * @param {?string} slot
     */
    useTheme(theme, slot = null) {
        if (slot !== null) {
            this.save(this.#slotThemesKey, { ...(this.#settingsData[this.#slotThemesKey] ?? {}), [slot]: theme })
            window.dispatchEvent(new CustomEvent('theme-changed', { detail: { id: theme.id, slot } }))
            window.dispatchEvent(new CustomEvent('appearance-changed'))

            if ((this.appearance.dynamic || this.appearance.automatic) && this.activeSlot === slot) {
                this.applySlot(slot)
            }

            return
        }

        this.#applyTheme(theme)
        this.save(this.#themeManager.localStorageKey, theme)
        window.dispatchEvent(new CustomEvent('theme-changed', { detail: { id: theme.id, slot: null } }))
    }

    /**
     * Asks to turn off Dynamic or Automatic before another theme is used.
     *
     * @param {string} id
     * @param {string} name
     * @returns {Promise<boolean>}
     */
    confirmThemeUse(id, name) {
        const appearance = this.appearance

        if ((!appearance.dynamic && !appearance.automatic) || String(id) === this.themeID()) {
            return Promise.resolve(true)
        }

        const title = document.querySelector('[data-turn-off-schedule-title]')
        const message = document.querySelector('[data-turn-off-schedule-message]')

        if (!title || !message) {
            return Promise.resolve(true)
        }

        const schedule = appearance.dynamic ? 'dynamic' : 'automatic'

        title.textContent = title.dataset[schedule]
        message.textContent = message.dataset[schedule].replace(':x', name)
        window.dispatchEvent(new CustomEvent('open-modal', { detail: { id: 'turn-off-schedule' } }))

        return new Promise((resolve) => {
            this.#pendingThemeUse = resolve
        })
    }

    #onClick(event) {
        const isConfirm = event.target.closest('[data-turn-off-schedule-confirm]') !== null
        const isCancel = event.target.closest('[data-turn-off-schedule-cancel]') !== null

        if (!isConfirm && !isCancel) {
            return
        }

        window.dispatchEvent(new CustomEvent('close-modal', { detail: { id: 'turn-off-schedule' } }))

        if (isConfirm) {
            this.updateAppearance({ dynamic: false, automatic: false })
        }

        this.#pendingThemeUse?.(isConfirm)
        this.#pendingThemeUse = null
    }

    #onDefaultThemesListed() {
        if (this.#refreshDefaultThemes()) {
            this.#applyTheme(this.#settingsData.theme)
        }
    }

    /**
     * Replaces stored default themes whose CSS no longer matches the default themes the page lists.
     *
     * @returns {boolean} Whether the theme in use was replaced.
     */
    #refreshDefaultThemes() {
        const element = document.querySelector('[data-default-themes]')

        if (!element) {
            return false
        }

        const defaultThemes = JSON.parse(element.textContent)
        const slotThemes = { ...(this.#settingsData[this.#slotThemesKey] ?? {}) }
        let hasOutdatedSlotTheme = false

        for (const [slot, theme] of Object.entries(slotThemes)) {
            const latestTheme = this.#latestDefaultTheme(theme, defaultThemes)

            if (latestTheme) {
                slotThemes[slot] = latestTheme
                hasOutdatedSlotTheme = true
            }
        }

        if (hasOutdatedSlotTheme) {
            this.save(this.#slotThemesKey, slotThemes)
        }

        const latestTheme = this.#latestDefaultTheme(this.#settingsData.theme, defaultThemes)

        if (latestTheme) {
            this.save(this.#themeManager.localStorageKey, latestTheme)
        }

        return latestTheme !== null
    }

    /**
     * Returns the listed default theme when the stored copy of it is outdated.
     *
     * @param {?object} theme
     * @param {object[]} defaultThemes
     * @returns {?object}
     */
    #latestDefaultTheme(theme, defaultThemes) {
        const defaultTheme = defaultThemes.find((candidate) => candidate.id === String(theme?.id))

        if (!defaultTheme || (defaultTheme.css === theme.css && defaultTheme.blackCSS === theme.blackCSS)) {
            return null
        }

        return defaultTheme
    }

    #storeSlotTheme(slot) {
        const storedTheme = this.#settingsData[this.#slotThemesKey]?.[slot]

        if (storedTheme) {
            return storedTheme
        }

        const defaultTheme = this.defaultTheme(this.#defaultSlotThemeIDs[slot])

        if (defaultTheme) {
            this.save(this.#slotThemesKey, { ...(this.#settingsData[this.#slotThemesKey] ?? {}), [slot]: defaultTheme })
        }

        return defaultTheme
    }

    // MARK: - Large Titles
    /**
     * Whether page titles show at their large size.
     *
     * @returns {boolean}
     */
    get largeTitles() {
        return this.#settingsData.largeTitles !== false
    }

    /**
     * Shows page titles at their large size, or at a regular heading size.
     *
     * @param {boolean} isEnabled
     */
    setLargeTitles(isEnabled) {
        this.save('largeTitles', isEnabled)
        this.#applyRootAttributes()
    }

    // MARK: - Scroll Edge Effect
    /**
     * How content fades out behind the bars.
     *
     * @returns {string}
     */
    get scrollEdgeEffect() {
        return this.#settingsData.scrollEdgeEffect ?? 'blur'
    }

    /**
     * Changes how content fades out behind the bars.
     *
     * @param {string} effect
     */
    setScrollEdgeEffect(effect) {
        this.save('scrollEdgeEffect', effect)
        this.#applyRootAttributes()
        window.dispatchEvent(new CustomEvent('scroll-edge-effect-changed'))
    }

    // MARK: - Motion
    /**
     * Whether animations and motion effects are kept to a minimum.
     *
     * @returns {boolean}
     */
    get reduceMotion() {
        return this.reduceMotionSync ? this.#reducedMotionQuery.matches : this.#settingsData.reduceMotion === true
    }

    /**
     * Whether Reduce Motion follows the device.
     *
     * @returns {boolean}
     */
    get reduceMotionSync() {
        return this.#settingsData.reduceMotionSync !== false
    }

    /**
     * Turns Reduce Motion on or off, and stops following a device that's set differently.
     *
     * @param {boolean} isEnabled
     */
    setReduceMotion(isEnabled) {
        this.save('reduceMotion', isEnabled)

        if (isEnabled !== this.#reducedMotionQuery.matches) {
            this.save('reduceMotionSync', false)
        }

        this.#onReduceMotionChanged()
    }

    /**
     * Makes Reduce Motion follow the device, or keeps it as it is now.
     *
     * @param {boolean} isEnabled
     */
    setReduceMotionSync(isEnabled) {
        this.save('reduceMotion', this.#reducedMotionQuery.matches)
        this.save('reduceMotionSync', isEnabled)
        this.#onReduceMotionChanged()
    }

    #onReduceMotionChanged() {
        this.#applyRootAttributes()
        window.dispatchEvent(new CustomEvent('reduce-motion-changed'))
    }

    // MARK: - Notifications
    /**
     * Whether new notifications show while the website is open.
     *
     * @returns {boolean}
     */
    get allowsNotifications() {
        return this.#settingsData.notificationsAllowed !== false
    }

    /**
     * Whether the notification icon shows a badge for unread notifications.
     *
     * @returns {boolean}
     */
    get notificationBadges() {
        return this.#settingsData.notificationBadges !== false
    }

    /**
     * Shows or hides the badge on the notification icon.
     *
     * @param {boolean} isEnabled
     */
    setNotificationBadges(isEnabled) {
        this.save('notificationBadges', isEnabled)
        this.#applyRootAttributes()
    }

    // MARK: - Apply Settings
    #applyTheme(theme) {
        const usesBlack = theme.blackCSS && this.appearance.trueBlack

        this.#themeManager.apply(usesBlack ? { ...theme, css: theme.blackCSS } : theme, this.#animatesThemeChanges)
    }

    #applyAppIcon(appIcon) {
        this.selectedAppIcon = { ...appIcon, url: AppIconEvents.imageURL(appIcon) }
        this.#appIconManager.apply(this.selectedAppIcon)
    }

    #applyRootAttributes() {
        const root = document.documentElement

        root.toggleAttribute('data-small-titles', !this.largeTitles)
        root.toggleAttribute('data-reduce-motion', this.reduceMotion)
        root.toggleAttribute('data-notification-badges-hidden', !this.notificationBadges)

        if (this.scrollEdgeEffect === 'blur') {
            root.removeAttribute('data-scroll-edge-effect')
        } else {
            root.setAttribute('data-scroll-edge-effect', this.scrollEdgeEffect)
        }
    }
}
