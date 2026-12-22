export default class TimeFormat {
    /**
     * Formats milliseconds as minutes, seconds and milliseconds.
     *
     * @param {number|null} milliseconds - the time
     *
     * @returns {string}
     */
    static format(milliseconds) {
        if (milliseconds === null || milliseconds === undefined || Number.isNaN(milliseconds)) {
            return ''
        }

        const sign = milliseconds < 0 ? '-' : ''
        const value = Math.abs(Math.round(milliseconds))
        const minutes = Math.floor(value / 60000)
        const seconds = Math.floor((value % 60000) / 1000)

        return `${sign}${minutes}:${String(seconds).padStart(2, '0')}.${String(value % 1000).padStart(3, '0')}`
    }

    /**
     * Formats a length in milliseconds as seconds.
     *
     * @param {number|null} milliseconds - the length
     *
     * @returns {string}
     */
    static formatLength(milliseconds) {
        if (milliseconds === null || milliseconds === undefined || Number.isNaN(milliseconds)) {
            return ''
        }

        return (milliseconds / 1000).toFixed(3)
    }

    /**
     * Reads a time like 1:23.456, 83.4 or 1:02:03.5 as milliseconds.
     *
     * @param {string} text - the typed time
     *
     * @returns {number|null}
     */
    static parse(text) {
        const value = String(text ?? '').trim().replace(',', '.')
        const match = value.match(/^(?:(\d{1,3}):)?(?:(\d{1,3}):)?(\d{1,5})(?:\.(\d{1,3}))?$/)

        if (!match) {
            return null
        }

        const [, first, second, seconds, fraction] = match
        const hours = second !== undefined ? Number(first) : 0
        const minutes = second !== undefined ? Number(second) : Number(first ?? 0)
        const milliseconds = fraction === undefined ? 0 : Number(fraction.padEnd(3, '0'))

        return ((hours * 60 + minutes) * 60 + Number(seconds)) * 1000 + milliseconds
    }
}
