@props(['fillStyle' => 'fill: var(--bg-secondary-color);', 'variant' => 'standard'])

@php
    $isTall = $variant === 'tall';
@endphp

<span {{ $attributes->merge(['class' => 'relative block shrink-0']) }}>
    <svg class="block w-full h-full overflow-hidden" viewBox="0 0 112 160" @if ($isTall) preserveAspectRatio="none" @endif>
        <rect width="112" height="160" style="{{ $fillStyle }}" mask="url(#svg-mask-film-cover)" />

        <foreignObject width="112" height="160" mask="url(#svg-mask-film-cover)">
            @if ($isTall)
                <div style="width: 112px; height: 168px; transform: scaleY(0.95238); transform-origin: top;">
                    {{ $slot }}
                </div>
            @else
                {{ $slot }}
            @endif
        </foreignObject>

        <x-film-cover-marks />
    </svg>

    <span class="absolute top-0 left-0 h-full w-full border border-solid border-black/20" style="border-radius: 7.1429% / 5%;"></span>
</span>
