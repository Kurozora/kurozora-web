<div x-data="schedulePicker({ maxMonths: @js(\App\Models\PostDraft::MAX_MONTHS_AHEAD) })">
    <x-feed.composer.dialog
        name="schedule"
        :title="__('Schedule post')"
        title-expression="step === 'day' ? {{ Js::from(__('Schedule post')) }} : {{ Js::from(__('Pick a time')) }}"
        back-when="step === 'time'"
        back-action="step = 'day'"
    >
        <div class="flex flex-col pr-4 pl-4" data-composer-schedule>
            <x-feed.composer.schedule-calendar x-show="step === 'day'" />

            <div class="flex flex-col grow" x-show="step === 'time'">
                <p class="text-sm text-center text-secondary" aria-live="polite" x-text="isValid ? summary : {{ Js::from(__('Choose a time in the future.')) }}"></p>

                <div class="relative flex justify-center gap-4" data-composer-wheels>
                    <div class="absolute inset-x-0 h-10 rounded-lg bg-secondary" data-composer-wheel-marker></div>

                    <template x-for="wheel in wheels" :key="wheel.name">
                        <div
                            class="relative w-14 overflow-y-auto no-scrollbar rounded-lg"
                            data-composer-wheel
                            tabindex="0"
                            role="spinbutton"
                            x-bind:data-wheel="wheel.name"
                            x-bind:aria-label="wheel.label"
                            x-bind:aria-valuetext="wheel.items[wheel.index].label"
                            x-on:scroll="onWheelScroll($event, wheel.name)"
                            x-on:keydown.up.prevent="turnWheel(wheel.name, -1)"
                            x-on:keydown.down.prevent="turnWheel(wheel.name, 1)"
                        >
                            <template x-for="(item, index) in wheel.items" :key="item.value">
                                <div
                                    class="flex items-center justify-center h-10 text-lg tabular-nums"
                                    x-bind:class="{ 'opacity-50': index !== wheel.index }"
                                    x-text="item.label"
                                    x-on:click="turnWheelTo(wheel.name, index)"
                                ></div>
                            </template>
                        </div>
                    </template>
                </div>
            </div>
        </div>

        <div class="pt-2 pr-4 pb-4 pl-4">
            <x-button type="button" class="w-full" x-show="step === 'day'" x-on:click="showTime()">{{ __('Next') }}</x-button>
            <x-button type="button" class="w-full" x-show="step === 'time'" x-bind:disabled="!isValid" x-on:click="confirm()">{{ __('Schedule') }}</x-button>
        </div>
    </x-feed.composer.dialog>

    <x-feed.composer.schedule-popover />
</div>

<script>
    function schedulePicker({ maxMonths }) {
        const locale = document.documentElement.lang || undefined
        const startOfDay = (date) => new Date(date.getFullYear(), date.getMonth(), date.getDate())
        const itemHeight = 40

        return {
            step: 'day',
            month: startOfDay(new Date()),
            day: startOfDay(new Date()),
            minutes: 0,
            listedMinutes: 0,
            yearsOpen: false,
            position: {},
            wheelTimers: {},

            init() {
                this.$watch('dialog', (dialog) => ['schedule', 'schedule-popover'].includes(dialog) && this.prepare())
            },

            prepare() {
                const isUsable = this.scheduledAt !== null && this.scheduledAt * 1000 > Date.now()
                const date = new Date(isUsable ? this.scheduledAt * 1000 : Math.ceil((Date.now() + 3600000) / 900000) * 900000)

                this.step = 'day'
                this.yearsOpen = false
                this.day = startOfDay(date)
                this.month = new Date(date.getFullYear(), date.getMonth(), 1)
                this.minutes = date.getHours() * 60 + date.getMinutes()
                this.listedMinutes = this.minutes

                if (this.dialog === 'schedule-popover') {
                    this.place()
                    this.whenShown('[data-composer-times]', () => this.showSelectedTime())
                }
            },

            // Waits for the element to have a size.
            whenShown(selector, callback) {
                const element = this.$root.querySelector(selector)
                const observer = new ResizeObserver(() => {
                    if (element.clientHeight > 0) {
                        observer.disconnect()
                        callback()
                    }
                })

                observer.observe(element)
            },

            place() {
                const margin = 8
                const width = 496
                const height = 400
                const anchor = this.scheduleAnchor.getBoundingClientRect()
                const root = this.isSheet ? { top: 0, left: 0 } : this.scheduleAnchor.closest('[data-composer]').getBoundingClientRect()
                const pageHeader = document.querySelector('[data-page-header]')
                const above = anchor.top - margin - height
                const below = anchor.bottom + margin
                const fitsBelow = below + height + margin <= window.innerHeight
                const fitsAbove = above >= (this.isSheet || !pageHeader ? margin : pageHeader.getBoundingClientRect().bottom + margin)
                const lowestTop = this.isSheet ? Math.max(margin, window.innerHeight - height - margin) : below
                const top = fitsBelow || !fitsAbove ? Math.min(below, lowestTop) : above
                const left = Math.max(margin, Math.min(anchor.left, document.documentElement.clientWidth - width - margin))

                this.position = { top: `${top - root.top}px`, left: `${left - root.left}px` }
            },

            get today() {
                return startOfDay(new Date())
            },

            get lastDate() {
                const date = new Date()
                date.setMonth(date.getMonth() + maxMonths)

                return date
            },

            get monthLabel() {
                return this.month.toLocaleDateString(locale, { month: 'long', year: 'numeric' })
            },

            get canShowPreviousMonth() {
                return this.month > this.today
            },

            get canShowNextMonth() {
                return new Date(this.month.getFullYear(), this.month.getMonth() + 1, 1) <= this.lastDate
            },

            get firstWeekday() {
                const details = new Intl.Locale(locale ?? navigator.language)
                const weekInfo = details.getWeekInfo?.() ?? details.weekInfo

                return (weekInfo?.firstDay ?? 7) % 7
            },

            get weekdays() {
                return Array.from({ length: 7 }, (_, index) => new Date(2023, 0, 1 + this.firstWeekday + index).toLocaleDateString(locale, { weekday: 'short' }))
            },

            get days() {
                const offset = (this.month.getDay() - this.firstWeekday + 7) % 7

                return Array.from({ length: 42 }, (_, index) => {
                    const date = new Date(this.month.getFullYear(), this.month.getMonth(), index - offset + 1)
                    const isOutside = date.getMonth() !== this.month.getMonth()

                    return {
                        key: `${this.month.getTime()}-${index}`,
                        date,
                        number: date.getDate().toLocaleString(locale),
                        label: date.toLocaleDateString(locale, { dateStyle: 'full' }),
                        isToday: !isOutside && date.getTime() === this.today.getTime(),
                        isSelected: !isOutside && date.getTime() === this.day.getTime(),
                        isDisabled: isOutside || date < this.today || date > this.lastDate,
                    }
                })
            },

            get years() {
                const firstYear = this.today.getFullYear()

                return Array.from({ length: this.lastDate.getFullYear() - firstYear + 1 }, (_, index) => firstYear + index)
            },

            get times() {
                const formatter = new Intl.DateTimeFormat(locale, { timeStyle: 'short' })
                const now = new Date()
                const quarters = Array.from({ length: 96 }, (_, index) => index * 15)

                return [...new Set([...quarters, this.listedMinutes])].sort((first, second) => first - second).map((minutes) => {
                    const date = this.dateAt(minutes)

                    return {
                        minutes,
                        label: formatter.format(date),
                        isSelected: minutes === this.minutes,
                        isDisabled: date <= now || date > this.lastDate,
                    }
                })
            },

            get timeValue() {
                return [Math.floor(this.minutes / 60), this.minutes % 60].map((value) => String(value).padStart(2, '0')).join(':')
            },

            get timeZoneLabel() {
                return new Intl.DateTimeFormat(locale, { timeZoneName: 'short' })
                    .formatToParts(this.date)
                    .find((part) => part.type === 'timeZoneName')?.value ?? ''
            },

            get usesTwelveHours() {
                return new Intl.DateTimeFormat(locale, { hour: 'numeric' }).resolvedOptions().hour12 === true
            },

            get wheels() {
                const hour = Math.floor(this.minutes / 60)
                const twoDigits = (value) => value.toLocaleString(locale, { minimumIntegerDigits: 2 })
                const wheels = [
                    {
                        name: 'hour',
                        label: {{ Js::from(__('Hour')) }},
                        index: this.usesTwelveHours ? hour % 12 : hour,
                        items: Array.from({ length: this.usesTwelveHours ? 12 : 24 }, (_, value) => ({
                            value,
                            label: this.usesTwelveHours ? (value || 12).toLocaleString(locale) : twoDigits(value),
                        })),
                    },
                    {
                        name: 'minute',
                        label: {{ Js::from(__('Minute')) }},
                        index: this.minutes % 60,
                        items: Array.from({ length: 60 }, (_, value) => ({ value, label: twoDigits(value) })),
                    },
                ]

                if (this.usesTwelveHours) {
                    wheels.push({
                        name: 'period',
                        label: {{ Js::from(__('AM or PM')) }},
                        index: hour < 12 ? 0 : 1,
                        items: [0, 12].map((value) => ({ value, label: this.periodLabel(value) })),
                    })
                }

                return wheels
            },

            get date() {
                return this.dateAt(this.minutes)
            },

            get isValid() {
                return this.date > new Date() && this.date <= this.lastDate
            },

            get summary() {
                return {{ Js::from(__('Your post will be sent on :date at :time.')) }}
                    .replace(':date', () => this.date.toLocaleDateString(locale, { dateStyle: 'medium' }))
                    .replace(':time', () => this.date.toLocaleTimeString(locale, { timeStyle: 'short' }))
            },

            periodLabel(hour) {
                return new Intl.DateTimeFormat(locale, { hour: 'numeric', hour12: true })
                    .formatToParts(new Date(2023, 0, 1, hour))
                    .find((part) => part.type === 'dayPeriod')?.value ?? (hour < 12 ? 'AM' : 'PM')
            },

            dateAt(minutes) {
                return new Date(this.day.getFullYear(), this.day.getMonth(), this.day.getDate(), Math.floor(minutes / 60), minutes % 60)
            },

            showMonth(change) {
                this.month = new Date(this.month.getFullYear(), this.month.getMonth() + change, 1)
            },

            showYear(year) {
                const firstMonth = new Date(this.today.getFullYear(), this.today.getMonth(), 1)
                const lastMonth = new Date(this.lastDate.getFullYear(), this.lastDate.getMonth(), 1)

                this.month = new Date(Math.min(lastMonth, Math.max(firstMonth, new Date(year, this.month.getMonth(), 1))))
                this.yearsOpen = false
            },

            typeTime(input) {
                const [hour, minute] = input.value.split(':').map(Number)

                if (Number.isNaN(hour) || Number.isNaN(minute)) {
                    input.value = this.timeValue
                    return
                }

                this.minutes = hour * 60 + minute
                this.listedMinutes = this.minutes
                this.$nextTick(() => this.showSelectedTime())
            },

            showSelectedTime() {
                const list = this.$root.querySelector('[data-composer-times]')
                const button = list?.querySelector('[aria-pressed="true"]')

                list?.scrollTo({ top: (button?.offsetTop ?? 0) - (list.clientHeight - itemHeight) / 2, behavior: 'instant' })
            },

            selectDay(date) {
                this.day = date
            },

            showTime() {
                this.step = 'time'
                this.whenShown('[data-composer-wheels]', () => this.wheels.forEach((wheel) => this.scrollWheel(wheel.name, 'instant')))
            },

            scrollWheel(name, behavior) {
                const { index } = this.wheels.find((wheel) => wheel.name === name)

                this.$root.querySelector(`[data-wheel="${name}"]`)?.scrollTo({ top: index * itemHeight, behavior })
            },

            onWheelScroll(event, name) {
                const element = event.currentTarget

                clearTimeout(this.wheelTimers[name])
                this.wheelTimers[name] = setTimeout(() => this.setWheel(name, Math.round(element.scrollTop / itemHeight)), 80)
            },

            setWheel(name, index) {
                const hour = Math.floor(this.minutes / 60)
                const minute = this.minutes % 60
                const { items } = this.wheels.find((wheel) => wheel.name === name)
                const { value } = items[Math.max(0, Math.min(index, items.length - 1))]

                if (name === 'minute') {
                    this.minutes = hour * 60 + value
                } else if (name === 'period') {
                    this.minutes = (hour % 12 + value) * 60 + minute
                } else {
                    this.minutes = (this.usesTwelveHours && hour >= 12 ? value + 12 : value) * 60 + minute
                }
            },

            turnWheel(name, change) {
                this.turnWheelTo(name, this.wheels.find((wheel) => wheel.name === name).index + change)
            },

            turnWheelTo(name, index) {
                this.setWheel(name, index)
                this.scrollWheel(name, 'smooth')
            },

            confirm() {
                this.scheduledAt = Math.floor(this.date.getTime() / 1000)
                this.closeDialog()
            },
        }
    }
</script>
