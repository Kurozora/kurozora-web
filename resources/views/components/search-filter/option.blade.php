@props(['value', 'state' => null, 'variant' => 'pill'])

@php
    $isSelected = $state === 'included';
    $isExcluded = $state === 'excluded';
    $stateClasses = $isSelected ? 'bg-tint btn-text-tinted' : 'bg-secondary hover:bg-tertiary';
    $variantClasses = match ($variant) {
        'clock' => 'w-24 h-24 shrink-0',
        default => 'w-full min-h-11 pt-3 pb-3 pl-4 pr-4',
    };
    $titleClasses = match ($variant) {
        'clock' => 'text-2xl leading-tight font-bold',
        default => 'max-w-full font-semibold break-words',
    };
    $detailClasses = match ($variant) {
        'clock' => 'text-xs font-bold uppercase',
        default => 'text-xs',
    };
@endphp

<button
    {{ $attributes->merge(['class' => 'relative flex flex-col items-center justify-center text-center rounded-full cursor-pointer transition duration-150 ease-in-out ' . $variantClasses . ' ' . $stateClasses]) }}
    type="button"
    aria-pressed="{{ $state === null ? 'false' : 'true' }}"
    data-filter-option="{{ $value }}"
    data-applied="{{ $state }}"
    @if ($isSelected)
        data-selected
    @elseif ($isExcluded)
        data-excluded
    @endif
>
    @if ($variant === 'clock')
        <svg class="absolute inset-0 w-full h-full {{ $isSelected ? '' : 'text-secondary' }}" viewBox="0 0 96 96" aria-hidden="true" data-filter-detail>
            <use href="#search-filter-clock-face" />
        </svg>
    @endif

    <span class="{{ $titleClasses }} {{ $isExcluded ? 'line-through text-secondary' : '' }}" data-filter-title>{{ $slot }}</span>

    @isset($detail)
        <span class="{{ $detailClasses }} {{ $isSelected ? '' : 'text-secondary' }}" data-filter-detail>{{ $detail }}</span>
    @endisset
</button>
