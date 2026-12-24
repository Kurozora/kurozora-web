export default class ThemeManager {
    localStorageKey = 'theme'

    /**
     * Applies the given theme.
     *
     * @param {object} theme
     * @param {boolean} animated
     */
    apply(theme, animated = false) {
        document.documentElement.toggleAttribute('data-theme-fading', animated)

        let styleTag = document.getElementById('kurozora-theme-style')

        if (!styleTag) {
            styleTag = document.createElement('style')
            styleTag.id = 'kurozora-theme-style'
            document.head.appendChild(styleTag)
        }

        styleTag.innerHTML = theme.css

        const backgroundColor = theme.css.match(/--bg-primary-color:\s*([^;]+);/)?.[1]

        if (!backgroundColor) {
            return
        }

        document.querySelectorAll('meta[name="theme-color"]').forEach((themeColorElement) => {
            themeColorElement.content = backgroundColor
        })
    }

    /**
     * Removes any applied theme.
     */
    reset() {
        document.getElementById('kurozora-theme-style')?.remove()
    }
}
