@props(['title', 'segments'])

@php
    $fillClasses = [
        'good' => 'bg-[#0ca30c]',
        'warning' => 'bg-[#fab219]',
        'critical' => 'bg-[#d03b3b]',
    ];
    $iconClasses = [
        'good' => 'text-[#0ca30c]',
        'warning' => 'text-[#fab219]',
        'critical' => 'text-[#d03b3b]',
    ];
    $icons = [
        'good' => 'checkmark_circle',
        'warning' => 'exclamationmark_circle',
        'critical' => 'xmark_circle',
    ];
    $total = array_sum(array_column($segments, 'value'));
@endphp

<div {{ $attributes->merge(['class' => 'flex flex-col gap-3']) }}>
    <div class="flex gap-0.5 h-3 bg-tertiary rounded-full overflow-hidden" role="img" aria-label="{{ $title }}: {{ collect($segments)->map(fn (array $segment) => $segment['label'] . ' ' . number_format($segment['value']))->implode(', ') }}">
        @foreach ($segments as $segment)
            @if ($segment['value'] > 0)
                <div class="h-full {{ $fillClasses[$segment['status']] }}" style="flex-grow: {{ $segment['value'] }}" title="{{ $segment['label'] }}: {{ number_format($segment['value']) }}"></div>
            @endif
        @endforeach
    </div>

    <ul class="flex flex-wrap gap-x-5 gap-y-1 text-sm">
        @foreach ($segments as $segment)
            <li class="flex items-center gap-1.5">
                <span class="{{ $iconClasses[$segment['status']] }}">@svg($icons[$segment['status']], 'fill-current', ['width' => 14])</span>
                <span>{{ $segment['label'] }}</span>
                <span class="text-secondary tabular-nums">{{ number_format($segment['value']) }}@if ($total > 0) ({{ \Illuminate\Support\Number::percentage($segment['value'] / $total * 100, maxPrecision: 1) }})@endif</span>
            </li>
        @endforeach
    </ul>
</div>
