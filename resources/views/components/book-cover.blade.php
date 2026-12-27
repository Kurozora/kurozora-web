@props(['fillStyle' => 'fill: var(--bg-secondary-color);'])

<span {{ $attributes->merge(['class' => 'relative block shrink-0']) }}>
    <svg class="block w-full h-full overflow-hidden" viewBox="0 0 112 160">
        <rect width="100%" height="100%" style="{{ $fillStyle }}" mask="url(#svg-mask-book-cover)" />

        <foreignObject width="112" height="160" mask="url(#svg-mask-book-cover)">
            {{ $slot }}
        </foreignObject>

        <x-book-cover-sheen />
    </svg>

    <div class="absolute top-0 left-0 h-full w-full"></div>
</span>
