@props(['href'])

<svg {{ $attributes }} viewBox="0 0 112 160">
    <g mask="url(#svg-mask-film-cover)">
        <rect class="cell" width="112" height="160" />
        <image href="{{ $href }}" width="112" height="160" preserveAspectRatio="xMidYMid slice" />
    </g>

    <x-film-cover-marks />
</svg>
