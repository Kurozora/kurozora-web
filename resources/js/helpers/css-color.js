export default class CSSColor {
    /**
     * Returns the given color, or its hex fallback where the browser can't draw its color space.
     *
     * @param {?string} color - a hex or `color()` CSS color
     *
     * @returns {?string}
     */
    static supported(color) {
        if (!color || CSS.supports('color', color)) {
            return color
        }

        const channels = color.match(/^color\([\w-]+ ([\d.]+) ([\d.]+) ([\d.]+)\)$/)

        if (!channels) {
            return color
        }

        return '#' + channels.slice(1).map((channel) => Math.round(channel * 255).toString(16).padStart(2, '0')).join('')
    }
}
