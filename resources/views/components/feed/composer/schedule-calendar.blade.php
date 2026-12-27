<div {{ $attributes }}>
    <div class="relative flex items-center justify-between pb-2">
        <x-circle-button type="button" title="{{ __('Previous month') }}" aria-label="{{ __('Previous month') }}" x-bind:disabled="!canShowPreviousMonth" x-on:click="showMonth(-1)">
            @svg('chevron_backward', 'fill-current', ['width' => '12'])
        </x-circle-button>

        <button type="button" class="flex items-center gap-1 h-8 font-semibold" aria-haspopup="true" title="{{ __('Choose a year') }}" x-bind:aria-expanded="yearsOpen" x-on:click="yearsOpen = !yearsOpen">
            <span aria-live="polite" x-text="monthLabel"></span>
            @svg('chevron_down_stroke', 'stroke-current text-secondary', ['width' => '16', 'fill' => 'none', 'aria-hidden' => 'true'])
        </button>

        <x-circle-button type="button" title="{{ __('Next month') }}" aria-label="{{ __('Next month') }}" x-bind:disabled="!canShowNextMonth" x-on:click="showMonth(1)">
            @svg('chevron_forward', 'fill-current', ['width' => '12'])
        </x-circle-button>

        <div
            class="absolute flex flex-col w-28 bg-secondary border border-primary rounded-lg shadow-xl overflow-hidden z-10"
            style="display: none;"
            data-composer-years
            x-show="yearsOpen"
            x-on:click.outside="yearsOpen = false"
        >
            <template x-for="year in years" :key="year">
                <button type="button" class="flex items-center justify-between h-10 pl-4 pr-4 font-semibold tabular-nums hover:bg-tertiary" x-bind:aria-pressed="year === month.getFullYear()" x-on:click="showYear(year)">
                    <span x-text="year"></span>
                    <span class="text-tint" x-show="year === month.getFullYear()">@svg('checkmark', 'fill-current', ['width' => '12', 'aria-hidden' => 'true'])</span>
                </button>
            </template>
        </div>
    </div>

    <div data-composer-calendar aria-hidden="true">
        <template x-for="weekday in weekdays" :key="weekday">
            <span class="text-xs text-center text-secondary" x-text="weekday"></span>
        </template>
    </div>

    <div data-composer-calendar>
        <template x-for="listedDay in days" :key="listedDay.key">
            <button
                type="button"
                class="flex items-center justify-center w-10 h-10 rounded-full tabular-nums"
                x-bind:class="{ 'bg-tint btn-text-tinted': listedDay.isSelected, 'text-tint': listedDay.isToday && !listedDay.isSelected, 'opacity-50': listedDay.isDisabled }"
                x-bind:disabled="listedDay.isDisabled"
                x-bind:aria-label="listedDay.label"
                x-bind:aria-pressed="listedDay.isSelected"
                x-text="listedDay.number"
                x-on:click="selectDay(listedDay.date)"
            ></button>
        </template>
    </div>
</div>
