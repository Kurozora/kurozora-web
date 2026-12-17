@props(['label', 'value', 'detail' => null])

<div {{ $attributes->merge(['class' => 'flex flex-col gap-1 pt-3 pb-3 pl-4 pr-4 bg-secondary rounded-xl']) }}>
    <p class="text-sm text-secondary">{{ $label }}</p>
    <p class="text-2xl font-semibold tabular-nums" title="{{ is_int($value) ? number_format($value) : $value }}">{{ is_int($value) ? ($value < 10000 ? number_format($value) : \Illuminate\Support\Number::abbreviate($value, maxPrecision: 1)) : $value }}</p>
    <p class="min-h-4 text-xs text-secondary">{{ $detail }}</p>
</div>
