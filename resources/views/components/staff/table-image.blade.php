@props(['image' => null, 'shape' => 'square', 'symbol' => 'list_bullet', 'label' => '', 'isBlurred' => false])

@php
    $frameClasses = match ($shape) {
        'poster' => 'w-8 h-11 rounded-md',
        'portrait' => 'w-6 h-12 rounded-md',
        'circle' => 'w-10 h-10 rounded-full',
        'banner' => 'w-10 h-6 rounded-md',
        default => 'w-10 h-10 rounded-lg',
    };
    $cornerClass = match ($shape) {
        'circle' => 'rounded-full',
        'poster', 'portrait', 'banner' => 'rounded-md',
        default => 'rounded-lg',
    };
@endphp

<span class="flex items-center justify-center w-10 shrink-0">
    @if ($image)
        <span class="relative overflow-hidden bg-tertiary {{ $frameClasses }}">
            <img @class(['w-full h-full object-cover', 'blur-sm scale-125' => $isBlurred]) src="{{ $image }}" alt="" loading="lazy">

            <span class="absolute inset-0 border border-solid border-black/20 {{ $cornerClass }}"></span>
        </span>
    @else
        <span class="flex items-center justify-center {{ $frameClasses }} bg-tertiary text-secondary">
            @svg($symbol, 'fill-current', ['width' => 16])
        </span>
    @endif
</span>
