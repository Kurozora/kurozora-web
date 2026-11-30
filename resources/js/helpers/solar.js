// solar.js

export default class Solar {
    static #radian = Math.PI / 180
    static #dayLength = 86400000
    static #julian1970 = 2440587.5
    static #julian2000 = 2451545
    static #horizonAltitude = -0.833

    /**
     * Returns the altitude of the sun in degrees at the given moment and place.
     *
     * @param {Date} date
     * @param {number} latitude
     * @param {number} longitude
     * @returns {number}
     */
    static altitude(date, latitude, longitude) {
        const days = date.valueOf() / Solar.#dayLength + Solar.#julian1970 - Solar.#julian2000
        const meanLongitude = (280.46 + 0.9856474 * days) % 360
        const meanAnomaly = Solar.#radian * ((357.528 + 0.9856003 * days) % 360)
        const eclipticLongitude = Solar.#radian * (meanLongitude + 1.915 * Math.sin(meanAnomaly) + 0.02 * Math.sin(2 * meanAnomaly))
        const obliquity = Solar.#radian * (23.439 - 0.0000004 * days)
        const rightAscension = Math.atan2(Math.cos(obliquity) * Math.sin(eclipticLongitude), Math.cos(eclipticLongitude))
        const declination = Math.asin(Math.sin(obliquity) * Math.sin(eclipticLongitude))
        const siderealHours = (18.697374558 + 24.06570982441908 * days) % 24
        const hourAngle = Solar.#radian * (siderealHours * 15 + longitude) - rightAscension
        const latitudeRadians = Solar.#radian * latitude

        return Math.asin(Math.sin(latitudeRadians) * Math.sin(declination) + Math.cos(latitudeRadians) * Math.cos(declination) * Math.cos(hourAngle)) / Solar.#radian
    }

    /**
     * Returns whether the sun is below the horizon at the given moment and place.
     *
     * @param {Date} date
     * @param {number} latitude
     * @param {number} longitude
     * @returns {boolean}
     */
    static isNighttime(date, latitude, longitude) {
        return Solar.altitude(date, latitude, longitude) < Solar.#horizonAltitude
    }
}
