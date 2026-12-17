@props(['title', 'points', 'labels', 'tickEvery' => 1])

@php
    $values = array_values($points);
    $keys = array_keys($points);
    $count = count($values);
    $maxValue = max(1, ...$values);
@endphp

<figure {{ $attributes->merge(['class' => 'flex flex-col gap-3 pt-3 pb-3 pl-4 pr-4 bg-secondary rounded-xl']) }} data-column-chart>
    <figcaption class="flex items-baseline justify-between gap-3">
        <span class="font-semibold">{{ $title }}</span>

        <span class="flex items-baseline gap-2 shrink-0" aria-live="polite">
            <span class="text-sm text-secondary" data-column-chart-label>{{ __('Total') }}</span>
            <span class="font-semibold tabular-nums" data-column-chart-value>{{ number_format(array_sum($values)) }}</span>
        </span>
    </figcaption>

    <div class="flex flex-col gap-1.5">
        <div class="flex items-end gap-1 h-32">
            @foreach ($values as $index => $value)
                <button type="button" class="flex items-end flex-1 h-full min-w-0 cursor-pointer data-dimmed:opacity-35 transition-opacity" aria-pressed="false" data-column-chart-bar>
                    <span class="w-full bg-tint rounded-t-sm" @if ($value > 0) style="height: max(2px, {{ round($value / $maxValue * 100, 2) }}%)" @endif></span>
                    <span class="sr-only" data-column-chart-bar-label>{{ $labels[$keys[$index]] }}</span>
                    <span class="sr-only" data-column-chart-bar-value>{{ number_format($value) }}</span>
                </button>
            @endforeach
        </div>

        <div class="flex gap-1 border-t border-primary pt-1.5 text-[10px] text-secondary" aria-hidden="true">
            @foreach ($keys as $index => $key)
                <span class="flex justify-center flex-1 min-w-0 whitespace-nowrap">{{ ($count - 1 - $index) % $tickEvery === 0 ? $labels[$key] : '' }}</span>
            @endforeach
        </div>
    </div>
</figure>
