/**
 * The date of Easter Sunday.
 *
 * @param {number} year
 * @returns {Date}
 */
export default function easterSunday(year) {
    const goldenNumber = year % 19
    const century = Math.floor(year / 100)
    const yearOfCentury = year % 100
    const lunarCorrection = Math.floor((century - Math.floor((century + 8) / 25) + 1) / 3)
    const epact = (19 * goldenNumber + century - Math.floor(century / 4) - lunarCorrection + 15) % 30
    const weekdayOffset = (32 + 2 * (century % 4) + 2 * Math.floor(yearOfCentury / 4) - epact - (yearOfCentury % 4)) % 7
    const monthCorrection = Math.floor((goldenNumber + 11 * epact + 22 * weekdayOffset) / 451)
    const total = epact + weekdayOffset - 7 * monthCorrection + 114

    return new Date(year, Math.floor(total / 31) - 1, (total % 31) + 1)
}
