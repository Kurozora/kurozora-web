<svg viewBox="0 0 1 1" style="position: absolute; pointer-events: none; top: -1px; left: -1px; width: 1px; height: 1px;">
    <defs>
        <g id="svg-holes-film-cover">
            @foreach ([6.5, 23.75, 41, 58.25, 75.5, 92.75, 110, 127.25, 144.5] as $top)
                <rect x="3.5" y="{{ $top }}" width="5.5" height="9" rx="1.6" />
                <rect x="103" y="{{ $top }}" width="5.5" height="9" rx="1.6" />
            @endforeach
        </g>

        <mask id="svg-mask-film-cover" maskUnits="userSpaceOnUse" x="0" y="0" width="112" height="160">
            <rect width="112" height="160" rx="8" fill="white" />
            <use xlink:href="#svg-holes-film-cover" fill="black" />
        </mask>
    </defs>
</svg>
