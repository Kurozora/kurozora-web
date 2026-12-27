@props(['recap' => null])

@php
    $numerals = 'font-size: 169px; font-size: 66cqh; line-height: 1; letter-spacing: -0.045em; color: var(--recap-foreground);';
    $crescent = 'M0 35.72C34 49.32 70 43.2 100 19.4C70 37.08 34 42.52 0 35.72Z';
    $crescentBlurId = uniqid('recapCrescent');
@endphp

<div class="absolute top-0 left-0 h-full w-full" style="container-type: size; {{ $recap?->artworkStyle() }}" {{ $attributes }}>
    <div
        class="absolute top-0 left-0 h-full w-full"
        style="background: linear-gradient(135deg, var(--recap-color-1), var(--recap-color-2));"
    ></div>

    <div
        class="absolute top-0 left-0 h-full w-full"
        style="background: radial-gradient(circle at 72% 24%, rgb(var(--recap-bloom) / 30%), rgb(var(--recap-bloom) / 8%) 45%, transparent 72%);"
    ></div>

    <p
        class="absolute top-0 left-0 h-full w-full font-bold whitespace-nowrap"
        style="{{ $numerals }} filter: blur(0.1em); -webkit-mask-image: linear-gradient(to bottom, transparent 48%, black 93%); mask-image: linear-gradient(to bottom, transparent 48%, black 93%);"
    ><span class="absolute" style="left: -0.09em; bottom: -0.1em;" data-recap-year>{{ $recap?->shortYear() }}</span></p>

    <p
        class="absolute top-0 left-0 h-full w-full font-bold whitespace-nowrap"
        style="{{ $numerals }} -webkit-mask-image: linear-gradient(to bottom, black 48%, transparent 93%); mask-image: linear-gradient(to bottom, black 48%, transparent 93%);"
    ><span class="absolute" style="left: -0.09em; bottom: -0.1em;" data-recap-year>{{ $recap?->shortYear() }}</span></p>

    <svg class="absolute top-0 left-0 h-full w-full" viewBox="0 0 100 100" aria-hidden="true" focusable="false">
        <filter id="{{ $crescentBlurId }}" filterUnits="userSpaceOnUse" x="-20" y="-20" width="140" height="140">
            <feGaussianBlur stdDeviation="2" />
        </filter>

        <g filter="url(#{{ $crescentBlurId }})" style="isolation: isolate;">
            <path d="{{ $crescent }}" transform="translate(0 -3.06)" fill-opacity="0.6" style="fill: var(--recap-cool-fringe); mix-blend-mode: screen;" />
            <path d="{{ $crescent }}" transform="translate(0 3.06)" fill-opacity="0.55" style="fill: var(--recap-warm-fringe); mix-blend-mode: screen;" />
            <path d="{{ $crescent }}" fill="#ffffff" fill-opacity="0.7" style="mix-blend-mode: screen;" />
        </g>
    </svg>

    {{ $slot }}
</div>
