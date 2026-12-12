@php
    $locale = app()->getLocale();
    $fadeMask = 'mask-image: linear-gradient(to right, transparent 0, #000 24px, #000 calc(100% - 24px), transparent 100%); -webkit-mask-image: linear-gradient(to right, transparent 0, #000 24px, #000 calc(100% - 24px), transparent 100%);';
@endphp

<div class="flex items-center mt-4 text-xs" style="height: 28px;" aria-hidden="true">
    <span class="shrink-0 font-bold text-center" style="width: clamp(80px, 24%, 240px);" data-journal-year data-journal-start-year="{{ gmdate('Y', $scale->rangeStart) }}">{{ gmdate('Y', $scale->rangeEnd) }}</span>

    <div class="relative flex-1 min-w-0 h-full ml-2 overflow-hidden" style="{{ $fadeMask }}">
        <div class="relative h-full" style="width: max(100%, {{ $scale->dayCount() * 4 }}px);" data-journal-axis>
            @foreach ($scale->months as $month)
                @php
                    $monthDate = $arrangement->date($month)->locale($locale);
                    $isJanuary = $monthDate->month === 1;
                @endphp

                <span
                    @class(['absolute top-0 flex items-center h-full pl-1 font-semibold whitespace-nowrap', 'text-primary' => $isJanuary, 'text-secondary' => !$isJanuary])
                    style="left: {{ $scale->x($month) }};"
                    data-journal-month-label
                    data-journal-month-year="{{ $monthDate->year }}"
                >{{ $isJanuary ? $monthDate->isoFormat('MMM YYYY') : $monthDate->isoFormat('MMM') }}</span>
            @endforeach

            <span class="absolute top-0 flex items-center h-full font-semibold whitespace-nowrap" style="right: calc(100% - {{ $scale->x($arrangement->now) }} + 4px);" data-journal-today-label>{{ __('Today') }}</span>
        </div>
    </div>
</div>
