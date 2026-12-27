// journal.js

import Motion from './motion'

export default class JournalManager {
    #viewModeCookie = 'journal_view'
    #cookieLifetime = 34560000
    #containerSelector = '[data-paginated="journal"]'
    #wideCalendarWidth = 800
    #baseColors = {
        blue: 0x3987E5,
        orange: 0xD95926,
        aqua: 0x199E70,
        yellow: 0xC98500,
        magenta: 0xD55181,
        green: 0x0CA30C,
        violet: 0x9085E9,
        red: 0xE66767,
    }
    #colorOrders = {
        none: ['blue', 'orange', 'aqua', 'yellow', 'magenta', 'green', 'violet'],
        blue: ['orange', 'aqua', 'yellow', 'magenta', 'green', 'violet', 'red'],
        orange: ['blue', 'aqua', 'yellow', 'magenta', 'green', 'violet', 'red'],
        aqua: ['orange', 'blue', 'yellow', 'magenta', 'green', 'violet', 'red'],
        yellow: ['orange', 'aqua', 'blue', 'magenta', 'green', 'violet', 'red'],
        magenta: ['orange', 'aqua', 'yellow', 'blue', 'green', 'violet', 'red'],
        green: ['blue', 'orange', 'aqua', 'yellow', 'magenta', 'violet', 'red'],
        violet: ['orange', 'aqua', 'yellow', 'magenta', 'green', 'blue', 'red'],
        red: ['blue', 'orange', 'aqua', 'yellow', 'magenta', 'green', 'violet'],
    }
    #preparedElements = new WeakSet()
    #resizeObserver = new ResizeObserver((entries) => entries.forEach((entry) => this.#layout(entry.target)))
    #revealTimer = null
    #timelineHeldAt = null

    constructor() {
        document.addEventListener('click', (event) => this.#onClick(event))
        document.addEventListener('DOMContentLoaded', () => this.#prepare())
        document.addEventListener('livewire:navigated', () => this.#prepare())
        window.addEventListener('theme-changed', () => requestAnimationFrame(() => this.#applyLaneColors()))
        window.addEventListener('scroll', () => this.#scheduleReveal(), { passive: true })

        if (document.readyState !== 'loading') {
            this.#prepare()
        }
    }

    #prepare() {
        const container = document.querySelector(this.#containerSelector)

        if (!document.querySelector('[data-journal]')) {
            return
        }

        this.#applyLaneColors()
        this.#prepareContent()

        if (container && !this.#preparedElements.has(container)) {
            this.#preparedElements.add(container)
            new MutationObserver(() => this.#prepareContent()).observe(container, { childList: true, subtree: true })
        }
    }

    #prepareContent() {
        for (const calendar of document.querySelectorAll('[data-journal-calendar]')) {
            if (!this.#preparedElements.has(calendar)) {
                this.#preparedElements.add(calendar)
                this.#resizeObserver.observe(calendar)
            }
        }

        for (const timeline of document.querySelectorAll('[data-journal-timeline]')) {
            if (!this.#preparedElements.has(timeline)) {
                this.#preparedElements.add(timeline)
                this.#timelineHeldAt = null
                timeline.addEventListener('scroll', () => this.#onTimelineScroll(timeline), { passive: true })
                timeline.addEventListener('pointerdown', () => this.#holdTimeline())
                timeline.addEventListener('wheel', (event) => Math.abs(event.deltaX) > Math.abs(event.deltaY) && this.#holdTimeline(), { passive: true })
                this.#resizeObserver.observe(timeline)
                timeline.scrollLeft = timeline.scrollWidth
            }
        }
    }

    #layout(element) {
        if (element.matches('[data-journal-calendar]')) {
            this.#layoutCalendar(element)
        } else if (element.matches('[data-journal-timeline]')) {
            this.#layoutTimelineAxis(element)
        }
    }

    #onClick(event) {
        if (event.defaultPrevented || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || event.button > 0) {
            return
        }

        const viewLink = event.target.closest('a[data-journal-view]')
        const monthLink = event.target.closest('a[data-journal-month]')
        const toggle = event.target.closest('[data-journal-toggle]')
        const row = event.target.closest('[data-journal-row]')
        const day = event.target.closest('[data-journal-day]')

        if (viewLink) {
            event.preventDefault()
            document.cookie = `${this.#viewModeCookie}=${viewLink.dataset.journalView}; Path=/journal; Max-Age=${this.#cookieLifetime}; SameSite=Lax; Secure`
            this.#load(viewLink.href)
        } else if (monthLink) {
            event.preventDefault()
            this.#load(monthLink.href)
        } else if (toggle) {
            this.#toggle(toggle)
        } else if (row && !event.target.closest('a, button')) {
            const rowToggle = row.querySelector('[data-journal-toggle]')

            if (rowToggle) {
                this.#toggle(rowToggle)
            }
        } else if (day) {
            this.#selectDay(day)
        }
    }

    #load(url) {
        const container = document.querySelector(this.#containerSelector)

        if (container) {
            window.paginationManager.load(container, url, { history: 'push', progress: true })
        }
    }

    async #toggle(toggle) {
        if (toggle.dataset.journalLoading) {
            return
        }

        const controls = toggle.getAttribute('aria-controls') ?? ''
        const toggles = [...document.querySelectorAll('[data-journal-toggle]')].filter((element) => element.getAttribute('aria-controls') === controls)
        const containers = controls.split(' ').map((id) => document.getElementById(id)).filter(Boolean)
        const isExpanded = toggle.getAttribute('aria-expanded') !== 'true'

        if (isExpanded && toggle.dataset.journalToggle && !containers.every((container) => container.hasChildNodes())) {
            toggle.dataset.journalLoading = 'true'

            try {
                const response = await fetch(toggle.dataset.journalToggle, { headers: { Accept: 'text/html' } })

                if (!response.ok) {
                    return
                }

                const fragment = document.createRange().createContextualFragment(await response.text())
                const parts = fragment.querySelectorAll('[data-journal-part]')

                containers.forEach((container, index) => container.replaceChildren(...(parts[index]?.childNodes ?? [])))
            } finally {
                delete toggle.dataset.journalLoading
            }
        }

        for (const element of toggles) {
            element.setAttribute('aria-expanded', String(isExpanded))
            element.querySelector('svg')?.classList.toggle('rotate-180', isExpanded)
        }

        for (const container of containers) {
            container.toggleAttribute('hidden', !isExpanded)
        }
    }

    // MARK: - Calendar

    async #selectDay(day) {
        const calendar = day.closest('[data-journal-calendar]')
        const column = calendar.querySelector('[data-journal-day-column]')
        const key = day.dataset.journalDay

        for (const cell of calendar.querySelectorAll('[data-journal-day]')) {
            const isSelected = cell === day
            const number = cell.querySelector('[data-journal-day-number]')
            const isToday = number.hasAttribute('data-journal-today')

            cell.setAttribute('aria-pressed', String(isSelected))
            number.classList.toggle('bg-tint', isSelected)
            number.classList.toggle('btn-text-tinted', isSelected)
            number.classList.toggle('text-tint', isToday && !isSelected)
            number.classList.toggle('font-semibold', isToday || isSelected)

            for (const poster of cell.querySelectorAll('[data-journal-day-poster]')) {
                poster.style.outline = isSelected ? '2px solid var(--tint-color)' : ''
                poster.style.outlineOffset = isSelected ? '1px' : ''
            }
        }

        let list = column.querySelector(`[data-journal-day-list="${CSS.escape(key)}"]`)

        if (!list && day.dataset.journalDayUrl) {
            const response = await fetch(day.dataset.journalDayUrl, { headers: { Accept: 'text/html' } })

            if (response.ok) {
                column.prepend(document.createRange().createContextualFragment(await response.text()))
                list = column.querySelector(`[data-journal-day-list="${CSS.escape(key)}"]`)
            }
        }

        // A later selection may have finished loading first.
        if (day.getAttribute('aria-pressed') !== 'true') {
            return
        }

        for (const dayList of column.querySelectorAll('[data-journal-day-list]')) {
            dayList.toggleAttribute('hidden', dayList !== list)
        }

        column.querySelector('[data-journal-day-empty]')?.toggleAttribute('hidden', !!list)
    }

    #layoutCalendar(calendar) {
        const layout = calendar.querySelector('[data-journal-calendar-layout]')
        const grid = calendar.querySelector('[data-journal-calendar-grid]')
        const column = calendar.querySelector('[data-journal-day-column]')
        const isWide = calendar.clientWidth >= this.#wideCalendarWidth

        layout.style.flexDirection = isWide ? 'row' : ''
        column.style.width = isWide ? `${Math.min(Math.max(320, calendar.clientWidth * 0.36), 375)}px` : ''
        column.style.flexShrink = isWide ? '0' : ''

        if (isWide) {
            const top = grid.getBoundingClientRect().top + window.scrollY
            const weekCount = Math.ceil(grid.children.length / 7)
            grid.style.height = `${Math.max(window.innerHeight - top - 16, weekCount * 120)}px`
            grid.style.gridAutoRows = 'minmax(0, 1fr)'
        } else {
            grid.style.height = ''
            grid.style.gridAutoRows = '48px'
        }

        for (const cell of grid.querySelectorAll('[data-journal-day]')) {
            const dot = cell.querySelector('[data-journal-day-dot]')
            const posters = cell.querySelector('[data-journal-day-posters]')

            if (dot) {
                dot.style.display = isWide ? 'none' : ''
            }

            if (posters) {
                posters.style.display = isWide ? 'flex' : 'none'

                if (isWide) {
                    this.#layoutPosters(cell, posters)
                }
            }
        }
    }

    #layoutPosters(cell, posters) {
        const spacing = 6
        const posterElements = [...posters.querySelectorAll('[data-journal-day-poster]')]
        const remaining = posters.querySelector('[data-journal-day-remaining]')
        const totalCount = posterElements.length + Number(remaining?.dataset.journalDayRemaining ?? 0)
        const width = cell.clientWidth - 12
        const height = cell.clientHeight - 44 - 10
        const maximumWidth = Math.min(height * 2 / 3, 80)
        const pairedWidth = Math.min((width - spacing) / 2, maximumWidth)
        const fittingCount = pairedWidth >= 54 ? 2 : 1
        const posterWidth = Math.max(Math.floor(fittingCount > 1 ? pairedWidth : Math.min(width, maximumWidth)), 0)
        const shownCount = Math.min(posterElements.length, fittingCount)

        posterElements.forEach((poster, index) => {
            poster.style.display = index < shownCount ? '' : 'none'
            poster.style.width = `${posterWidth}px`
            poster.style.maxWidth = ''
        })

        if (remaining) {
            const remainingCount = totalCount - shownCount
            const lastPoster = posterElements[shownCount - 1]

            remaining.hidden = remainingCount <= 0 || !lastPoster
            remaining.textContent = remaining.textContent.replace(/[\d,.]+/, remainingCount.toLocaleString())

            if (lastPoster) {
                remaining.style.right = `${posters.clientWidth - lastPoster.offsetLeft - lastPoster.offsetWidth + 4}px`
                remaining.style.bottom = `${posters.clientHeight - lastPoster.offsetTop - lastPoster.offsetHeight + 4}px`
            }
        }
    }

    // MARK: - Timeline

    #holdTimeline() {
        this.#timelineHeldAt = window.scrollY
    }

    #onTimelineScroll(timeline) {
        const axis = document.querySelector('[data-journal-axis]')
        const year = document.querySelector('[data-journal-year]')

        if (axis) {
            axis.style.transform = `translateX(${-timeline.scrollLeft}px)`
        }

        if (year) {
            const edge = timeline.scrollLeft + 24
            const passedLabel = [...document.querySelectorAll('[data-journal-month-label]')].filter((label) => label.offsetLeft <= edge).at(-1)
            year.textContent = passedLabel?.dataset.journalMonthYear ?? year.dataset.journalStartYear
        }
    }

    #layoutTimelineAxis(timeline) {
        const axis = document.querySelector('[data-journal-axis]')
        const year = document.querySelector('[data-journal-year]')
        const labelsColumn = document.querySelector('[data-journal-timeline-labels]')
        const track = timeline.firstElementChild

        if (!axis || !track) {
            return
        }

        if (year && labelsColumn) {
            year.style.width = `${labelsColumn.offsetWidth}px`
        }

        axis.style.width = `${track.offsetWidth}px`

        // Month names make way for Today.
        const today = axis.querySelector('[data-journal-today-label]')
        const todayStart = today.offsetLeft - 8
        const todayEnd = today.offsetLeft + today.offsetWidth + 8
        let previousEnd = -Infinity

        for (const label of axis.querySelectorAll('[data-journal-month-label]')) {
            const start = label.offsetLeft
            const end = start + label.offsetWidth
            const isHidden = (end > todayStart && start < todayEnd) || start < previousEnd + 8

            label.style.visibility = isHidden ? 'hidden' : ''
            previousEnd = isHidden ? previousEnd : end
        }

        this.#onTimelineScroll(timeline)
    }

    #scheduleReveal() {
        clearTimeout(this.#revealTimer)
        this.#revealTimer = setTimeout(() => this.#revealVisibleRows(), 200)
    }

    #revealVisibleRows() {
        const timeline = document.querySelector('[data-journal-timeline]')

        if (!timeline) {
            return
        }

        // A sideways scroll holds the timeline until the rows move a screen away.
        if (this.#timelineHeldAt !== null && Math.abs(window.scrollY - this.#timelineHeldAt) < window.innerHeight) {
            return
        }

        this.#timelineHeldAt = null

        const viewportStart = timeline.scrollLeft
        const viewportEnd = viewportStart + timeline.clientWidth
        const extents = []

        for (const row of timeline.firstElementChild.children) {
            const rect = row.getBoundingClientRect()

            if (row.hidden || rect.bottom < 0 || rect.top > window.innerHeight) {
                continue
            }

            const marks = [...row.querySelectorAll('[data-journal-mark]')]

            if (marks.length) {
                extents.push([Math.min(...marks.map((mark) => mark.offsetLeft)), Math.max(...marks.map((mark) => mark.offsetLeft + mark.offsetWidth))])
            }
        }

        if (!extents.length || extents.some(([start, end]) => end >= viewportStart && start <= viewportEnd)) {
            return
        }

        const latestEnd = Math.max(...extents.map(([, end]) => end))
        timeline.scrollTo({ left: Math.max(latestEnd - timeline.clientWidth + 48, 0), behavior: Motion.scrollBehavior })
    }

    // MARK: - Lane colors

    #applyLaneColors() {
        const root = document.querySelector('[data-journal]')

        if (!root) {
            return
        }

        const styles = getComputedStyle(document.documentElement)
        const background = this.#rgb(styles.getPropertyValue('--bg-primary-color'))
        const text = this.#rgb(styles.getPropertyValue('--primary-text-color'))
        const tint = this.#rgb(styles.getPropertyValue('--tint-color'))

        if (!background || !text || !tint) {
            return
        }

        this.#laneColors(background, text, tint).forEach((color, index) => {
            root.style.setProperty(`--journal-lane-${index}`, color)
        })
    }

    #laneColors(background, text, tint) {
        const backgroundLuminance = this.#luminance(background)
        const direction = this.#oklch(text).lightness > this.#oklch(background).lightness ? 1 : -1
        const tintComponents = this.#oklch(tint)
        let removedHue = 'none'

        if (tintComponents.chroma > 0.08) {
            const [nearest] = Object.entries(this.#baseColors)
                .map(([name, hex]) => [name, this.#hueDistance(this.#oklch(this.#hexRGB(hex)).hue, tintComponents.hue)])
                .sort((first, second) => first[1] - second[1])

            if (nearest[1] < 35) {
                removedHue = nearest[0]
            }
        }

        return this.#colorOrders[removedHue].map((name) => {
            const components = this.#oklch(this.#hexRGB(this.#baseColors[name]))
            let color = this.#srgb(components)

            while (this.#contrast(this.#luminance(color), backgroundLuminance) < 3 && components.lightness > 0.42 && components.lightness < 0.8) {
                components.lightness += direction * 0.005
                color = this.#srgb(components)
            }

            if (this.#contrast(this.#luminance(color), backgroundLuminance) < 3) {
                color = this.#hexRGB(this.#baseColors[name])
            }

            return `rgb(${color.map((channel) => Math.round(channel * 255)).join(' ')})`
        })
    }

    #rgb(value) {
        const context = document.createElement('canvas').getContext('2d', { willReadFrequently: true })

        if (!context || !value.trim()) {
            return null
        }

        context.fillStyle = value.trim()
        context.fillRect(0, 0, 1, 1)

        const [red, green, blue] = context.getImageData(0, 0, 1, 1).data
        return [red / 255, green / 255, blue / 255]
    }

    #hexRGB(hex) {
        return [(hex >> 16) & 0xFF, (hex >> 8) & 0xFF, hex & 0xFF].map((channel) => channel / 255)
    }

    #linear(channel) {
        return channel <= 0.04045 ? channel / 12.92 : Math.pow((channel + 0.055) / 1.055, 2.4)
    }

    #luminance(color) {
        const [red, green, blue] = color.map((channel) => this.#linear(channel))
        return 0.2126 * red + 0.7152 * green + 0.0722 * blue
    }

    #contrast(first, second) {
        return (Math.max(first, second) + 0.05) / (Math.min(first, second) + 0.05)
    }

    #hueDistance(first, second) {
        const difference = Math.abs(first - second) % 360
        return difference > 180 ? 360 - difference : difference
    }

    #oklch(color) {
        const [red, green, blue] = color.map((channel) => this.#linear(channel))
        const long = Math.cbrt(0.4122214708 * red + 0.5363325363 * green + 0.0514459929 * blue)
        const medium = Math.cbrt(0.2119034982 * red + 0.6806995451 * green + 0.1073969566 * blue)
        const short = Math.cbrt(0.0883024619 * red + 0.2817188376 * green + 0.6299787005 * blue)
        const labA = 1.9779984951 * long - 2.4285922050 * medium + 0.4505937099 * short
        const labB = 0.0259040371 * long + 0.7827717662 * medium - 0.8086757660 * short

        return {
            lightness: 0.2104542553 * long + 0.7936177850 * medium - 0.0040720468 * short,
            chroma: Math.hypot(labA, labB),
            hue: (Math.atan2(labB, labA) * 180 / Math.PI + 360) % 360,
        }
    }

    #srgb({ lightness, chroma, hue }) {
        let linear = this.#linearComponents(lightness, chroma, hue)

        while (chroma > 0 && !linear.every((channel) => channel >= -0.0001 && channel <= 1.0001)) {
            chroma -= 0.002
            linear = this.#linearComponents(lightness, Math.max(chroma, 0), hue)
        }

        return linear.map((channel) => {
            const clamped = Math.min(1, Math.max(0, channel))
            return clamped <= 0.0031308 ? clamped * 12.92 : 1.055 * Math.pow(clamped, 1 / 2.4) - 0.055
        })
    }

    #linearComponents(lightness, chroma, hue) {
        const labA = chroma * Math.cos(hue * Math.PI / 180)
        const labB = chroma * Math.sin(hue * Math.PI / 180)
        const long = Math.pow(lightness + 0.3963377774 * labA + 0.2158037573 * labB, 3)
        const medium = Math.pow(lightness - 0.1055613458 * labA - 0.0638541728 * labB, 3)
        const short = Math.pow(lightness - 0.0894841775 * labA - 1.2914855480 * labB, 3)

        return [
            4.0767416621 * long - 3.3077115913 * medium + 0.2309699292 * short,
            -1.2684380046 * long + 2.6097574011 * medium - 0.3413193965 * short,
            -0.0041960863 * long - 0.7034186147 * medium + 1.7076147010 * short,
        ]
    }
}
