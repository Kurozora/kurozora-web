@props(['fillStyle' => 'fill: var(--bg-secondary-color);', 'variant' => 'standard'])

@php
    $isTall = $variant === 'tall';
@endphp

<span {{ $attributes->merge(['class' => 'relative block shrink-0']) }}>
    <svg class="block w-full h-full overflow-hidden" viewBox="0 0 112 160" @if ($isTall) preserveAspectRatio="none" @endif>
        <rect width="100%" height="100%" style="{{ $fillStyle }}" mask="url(#svg-mask-book-cover)" />

        <foreignObject width="112" height="160" mask="url(#svg-mask-book-cover)">
            @if ($isTall)
                <div style="width: 112px; height: 168px; transform: scaleY(0.95238); transform-origin: top;">
                    {{ $slot }}
                </div>
            @else
                {{ $slot }}
            @endif
        </foreignObject>

        <x-book-cover-sheen />
    </svg>

    <div class="absolute top-0 left-0 h-full w-full"></div>
</span>
