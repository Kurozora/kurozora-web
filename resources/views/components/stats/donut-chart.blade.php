@props(['title', 'segments', 'centerValue' => null, 'centerLabel' => null, 'isCenterShare' => false])

@php
    $categoricalColors = ['#3987e5', '#d95926', '#199e70', '#c98500', '#d55181', '#0ca30c', '#9085e9', '#e66767'];
    $namedColors = ['tint' => 'var(--tint-color)', 'rest' => 'var(--bg-tertiary-color)'];
    $radius = 52;
    $strokeWidth = 16;
    $size = 2 * $radius + $strokeWidth;
    $circumference = 2 * M_PI * $radius;
    $segments = collect($segments)->values();

    if ($segments->count() > count($categoricalColors)) {
        $keptIndexes = $segments->sortByDesc('value')->take(count($categoricalColors) - 1)->keys()->all();
        $segments = $segments->only($keptIndexes)
            ->values()
            ->push(['label' => __('Other'), 'value' => $segments->except($keptIndexes)->sum('value')]);
    }

    $segments = $segments
        ->map(fn (array $segment, int $index) => [
            ...$segment,
            'color' => $namedColors[$segment['color'] ?? ''] ?? $categoricalColors[$index],
        ])
        ->all();
    $total = array_sum(array_column($segments, 'value'));
    $gap = count(array_filter($segments, fn (array $segment) => $segment['value'] > 0)) > 1 ? 2 : 0;
    $percentOf = function (int $value) use ($total) {
        $share = $total === 0 ? 0 : $value / $total * 100;

        return match (true) {
            $value > 0 && $share < 0.05 => __('<:x', ['x' => \Illuminate\Support\Number::percentage(0.1, maxPrecision: 1)]),
            $value < $total && $share >= 99.95 => __('>:x', ['x' => \Illuminate\Support\Number::percentage(99.9, maxPrecision: 1)]),
            default => \Illuminate\Support\Number::percentage($share, maxPrecision: 1),
        };
    };
    $centerValue = $isCenterShare ? $percentOf($segments[0]['value'] ?? 0) : $centerValue;
    $offset = 0;
@endphp

<figure {{ $attributes->merge(['class' => 'flex flex-col gap-3 pt-3 pb-4 pl-4 pr-4 bg-secondary rounded-xl']) }}>
    <figcaption class="flex items-baseline justify-between gap-3">
        <span class="font-semibold">{{ $title }}</span>

        <span class="flex items-baseline gap-2 shrink-0">
            <span class="text-sm text-secondary">{{ __('Total') }}</span>
            <span class="font-semibold tabular-nums">{{ number_format($total) }}</span>
        </span>
    </figcaption>

    <div class="flex flex-wrap items-center justify-center gap-x-6 gap-y-4">
        <div class="relative shrink-0 w-32 h-32">
            <svg class="w-full h-full -rotate-90" viewBox="0 0 {{ $size }} {{ $size }}" role="img" aria-label="{{ $title }}: {{ collect($segments)->map(fn (array $segment) => $segment['label'] . ' ' . number_format($segment['value']))->implode(', ') }}">
                @if ($total === 0)
                    <circle cx="{{ $size / 2 }}" cy="{{ $size / 2 }}" r="{{ $radius }}" fill="none" stroke="var(--bg-tertiary-color)" stroke-width="{{ $strokeWidth }}" />
                @endif

                @foreach ($segments as $segment)
                    @continue($segment['value'] <= 0)

                    @php
                        $length = $segment['value'] / $total * $circumference;
                        $drawnLength = max($length - $gap, 0.5);
                    @endphp

                    <circle cx="{{ $size / 2 }}" cy="{{ $size / 2 }}" r="{{ $radius }}" fill="none" stroke="{{ $segment['color'] }}" stroke-width="{{ $strokeWidth }}" stroke-dasharray="{{ round($drawnLength, 2) }} {{ round($circumference - $drawnLength, 2) }}" stroke-dashoffset="{{ round(-$offset, 2) }}">
                        <title>{{ __(':x: :y (:z)', ['x' => $segment['label'], 'y' => number_format($segment['value']), 'z' => $percentOf($segment['value'])]) }}</title>
                    </circle>

                    @php
                        $offset += $length;
                    @endphp
                @endforeach
            </svg>

            @if ($centerValue !== null)
                <div class="absolute inset-0 flex flex-col items-center justify-center pointer-events-none" aria-hidden="true">
                    <span class="text-xl font-bold tabular-nums">{{ $centerValue }}</span>

                    @if ($centerLabel !== null)
                        <span class="text-xs text-secondary">{{ $centerLabel }}</span>
                    @endif
                </div>
            @endif
        </div>

        <ul class="flex flex-col flex-1 gap-1.5 min-w-52 text-sm" aria-hidden="true">
            @foreach ($segments as $segment)
                <li class="flex items-center gap-2">
                    <svg class="shrink-0 w-2.5 h-2.5" viewBox="0 0 10 10"><circle cx="5" cy="5" r="5" fill="{{ $segment['color'] }}" /></svg>
                    <span class="flex-1 min-w-0 break-words">{{ $segment['label'] }}</span>
                    <span class="tabular-nums">{{ number_format($segment['value']) }}</span>
                    <span class="w-14 text-right text-secondary tabular-nums">{{ $percentOf($segment['value']) }}</span>
                </li>
            @endforeach
        </ul>
    </div>

    <div class="sr-only">
        <table>
            <caption>{{ $title }}</caption>
            @foreach ($segments as $segment)
                <tr>
                    <th scope="row">{{ $segment['label'] }}</th>
                    <td>{{ number_format($segment['value']) }}</td>
                    <td>{{ $percentOf($segment['value']) }}</td>
                </tr>
            @endforeach
        </table>
    </div>
</figure>
