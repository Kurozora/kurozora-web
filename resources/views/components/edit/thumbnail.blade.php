@props(['url' => null, 'musicId' => null, 'shape' => null, 'isBlurred' => false])

@php
    $shapeClasses = match ($shape) {
        'poster' => 'w-8 h-11 rounded-sm',
        'circle' => 'w-11 h-11 rounded-full',
        'small-circle' => 'w-8 h-8 rounded-full',
        'square' => 'w-11 h-11 rounded-sm',
        'banner' => 'w-20 h-11 rounded-sm',
        default => 'rounded-sm',
    };
    $cornerClass = in_array($shape, ['circle', 'small-circle'], true) ? 'rounded-full' : 'rounded-sm';
@endphp

<span {{ $attributes->merge(['class' => 'relative shrink-0 overflow-hidden bg-tertiary ' . $shapeClasses]) }} @if (filled($musicId)) data-music-detail data-am-id="{{ $musicId }}" @endif>
    @if ($url !== null)
        <img @class(['w-full h-full object-cover', 'blur-sm scale-125' => $isBlurred]) src="{{ $url }}" alt="" loading="lazy" @if (filled($musicId)) data-music-artwork @endif>
    @endif

    <span class="absolute inset-0 border border-solid border-black/20 {{ $cornerClass }}"></span>
</span>
