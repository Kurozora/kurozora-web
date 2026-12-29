import easterSunday from '../easter.js'

const EVENTS = [
    {
        days: (year) => [new Date(year, 0, 1), new Date(year, 0, 3)],
        icons: ['Event/Hanabi/hanabi.webp'],
    },
    {
        days: (year) => [new Date(year, 1, 1), new Date(year, 1, 14)],
        icons: ['Event/Love Bug/love_bug.webp', 'Event/Melting Kiss/melting_kiss.webp'],
        kuroChan: 'kuro-chan_valentine.webp',
    },
    {
        days: (year) => [new Date(year, 2, 1), new Date(year, 2, 14)],
        icons: ['Event/Sweet Return/sweet_return.webp', 'Event/White of Crime/white_of_crime.webp'],
    },
    {
        days: (year) => {
            const easter = easterSunday(year)
            return [addDays(easter, -7), addDays(easter, 1)]
        },
        icons: ['Event/Eggatha/eggatha.webp', 'Event/Eggstein/eggstein.webp'],
    },
    {
        days: (year) => [new Date(year, 3, 16), new Date(year, 3, 22)],
        icons: ['Event/Eco/eco.webp'],
    },
    {
        days: (year) => [new Date(year, 9, 18), new Date(year, 9, 31)],
        icons: ['Event/John/john.webp', "Event/Kur 'O Zora/kur_o_zora.webp"],
        kuroChan: 'kuro-chan_halloween.webp',
    },
    {
        days: (year) => [new Date(year, 11, 1), new Date(year, 11, 26)],
        icons: ['Event/Meri-Chri/meri-chri.webp'],
        kuroChan: 'kuro-chan_christmas.webp',
    },
    {
        days: (year) => [new Date(year, 11, 27), new Date(year, 11, 31)],
        icons: ['Event/Hanabi/hanabi.webp'],
    },
    {
        days: (year) => [new Date(year, 5, 21), new Date(year, 7, 31)],
        icons: ['Event/Pink Lemonade/pink_lemonade.webp', 'Event/Shio Suika/shio_suika.webp', 'Event/Hanabi/hanabi.webp'],
        followsHemisphere: true,
    },
]

const SOUTHERN_TIME_ZONES = new Set([
    'Africa/Blantyre', 'Africa/Bujumbura', 'Africa/Dar_es_Salaam', 'Africa/Gaborone', 'Africa/Harare', 'Africa/Johannesburg',
    'Africa/Kigali', 'Africa/Luanda', 'Africa/Lusaka', 'Africa/Maputo', 'Africa/Maseru', 'Africa/Mbabane', 'Africa/Windhoek',
    'America/Araguaina', 'America/Asuncion', 'America/Bahia', 'America/Belem', 'America/Boa_Vista', 'America/Buenos_Aires',
    'America/Campo_Grande', 'America/Catamarca', 'America/Cordoba', 'America/Coyhaique', 'America/Cuiaba', 'America/Eirunepe',
    'America/Fortaleza', 'America/Jujuy', 'America/La_Paz', 'America/Lima', 'America/Maceio', 'America/Manaus', 'America/Mendoza',
    'America/Montevideo', 'America/Noronha', 'America/Porto_Velho', 'America/Punta_Arenas', 'America/Recife', 'America/Rio_Branco',
    'America/Santarem', 'America/Santiago', 'America/Sao_Paulo', 'Asia/Dili', 'Atlantic/St_Helena', 'Atlantic/Stanley',
    'Indian/Antananarivo', 'Indian/Christmas', 'Indian/Cocos', 'Indian/Comoro', 'Indian/Mahe', 'Indian/Mauritius', 'Indian/Mayotte',
    'Indian/Reunion', 'Pacific/Apia', 'Pacific/Auckland', 'Pacific/Bougainville', 'Pacific/Chatham', 'Pacific/Easter',
    'Pacific/Efate', 'Pacific/Fakaofo', 'Pacific/Fiji', 'Pacific/Funafuti', 'Pacific/Gambier', 'Pacific/Guadalcanal',
    'Pacific/Marquesas', 'Pacific/Nauru', 'Pacific/Niue', 'Pacific/Norfolk', 'Pacific/Noumea', 'Pacific/Pago_Pago',
    'Pacific/Pitcairn', 'Pacific/Port_Moresby', 'Pacific/Rarotonga', 'Pacific/Tahiti', 'Pacific/Tongatapu', 'Pacific/Wallis',
])

const SOUTHERN_TIME_ZONE_AREAS = /^(Antarctica|Australia|America\/Argentina)\//

function addDays(date, days) {
    return new Date(date.getFullYear(), date.getMonth(), date.getDate() + days)
}

function daysBetween(start, end) {
    return Math.round((end - start) / 86_400_000)
}

export default class AppIconEvents {
    /**
     * The address of the image an app icon shows on a date.
     *
     * @param {{name: string, url: string|null}} appIcon
     * @param {Date} date
     * @returns {string|null}
     */
    static imageURL(appIcon, date = new Date()) {
        switch (appIcon.name) {
            case 'Automatic':
                return AppIconEvents.#url(AppIconEvents.#icon(date) ?? 'Default/Kurozora/Kurozora.webp')
            case 'Kuro-chan':
                return AppIconEvents.#url(AppIconEvents.#current(date)?.event.kuroChan ?? 'Default/Kuro-chan/kuro-chan.webp')
            default:
                return appIcon.url
        }
    }

    /**
     * The path of the event icon for a date.
     *
     * @param {Date} date
     * @returns {string|null}
     */
    static #icon(date) {
        const current = AppIconEvents.#current(date)

        if (current === null) {
            return null
        }

        const { event, dayIndex, dayCount } = current

        return event.icons[Math.floor((dayIndex * event.icons.length) / dayCount)]
    }

    /**
     * The event taking place on a date.
     *
     * @param {Date} date
     * @returns {{event: object, dayIndex: number, dayCount: number}|null}
     */
    static #current(date) {
        for (const event of EVENTS) {
            const day = event.followsHemisphere && AppIconEvents.#isSouthernHemisphere
                ? AppIconEvents.#northernDay(date)
                : addDays(date, 0)
            const [start, end] = event.days(day.getFullYear())

            if (day >= start && day <= end) {
                return { event, dayIndex: daysBetween(start, day), dayCount: daysBetween(start, end) + 1 }
            }
        }

        return null
    }

    /**
     * The day with the same season in the northern hemisphere.
     *
     * @param {Date} date
     * @returns {Date}
     */
    static #northernDay(date) {
        const lastDayOfMonth = new Date(date.getFullYear(), date.getMonth() + 7, 0).getDate()

        return new Date(date.getFullYear(), date.getMonth() + 6, Math.min(date.getDate(), lastDayOfMonth))
    }

    /**
     * Whether the device's time zone is in the southern hemisphere.
     *
     * @returns {boolean}
     */
    static get #isSouthernHemisphere() {
        const { timeZone } = Intl.DateTimeFormat().resolvedOptions()

        return SOUTHERN_TIME_ZONES.has(timeZone) || SOUTHERN_TIME_ZONE_AREAS.test(timeZone)
    }

    /**
     * The address of an app icon image.
     *
     * @param {string} path
     * @returns {string}
     */
    static #url(path) {
        return `/images/app-icons/${encodeURI(path).replaceAll("'", '%27')}`
    }
}
