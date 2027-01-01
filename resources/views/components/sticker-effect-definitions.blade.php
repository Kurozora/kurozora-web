@php
    $ramp = fn (string $direction) => 'data:image/svg+xml,' . rawurlencode('<svg xmlns="http://www.w3.org/2000/svg" width="512" height="512"><linearGradient id="a" ' . $direction . '><stop stop-opacity="0"/><stop offset="1"/></linearGradient><rect width="512" height="512" fill="url(#a)"/></svg>');
    $acrossRamp = $ramp('x2="1" y2="0"');
    $downRamp = $ramp('x2="0" y2="1"');

    // A table that's 1 in the middle and falls off to both sides.
    $peak = fn (float $width, float $flatWidth = 0, int $steps = 80) => collect(range(0, $steps))
        ->map(fn (int $step) => round(exp(-((max(0, abs($step / $steps - 0.5) - $flatWidth) / $width) ** 2)), 3))
        ->implode(' ');

    $rainbow = collect([[1, 0.35, 0.45], [1, 0.75, 0.3], [0.6, 1, 0.45], [0.3, 0.95, 0.95], [0.45, 0.55, 1], [0.95, 0.45, 1]]);
    $rainbow = $rainbow->concat($rainbow)->concat($rainbow)->push($rainbow->first());
@endphp

<svg viewBox="0 0 1 1" style="position: absolute; pointer-events: none; top: -1px; left: -1px; width: 1px; height: 1px;" aria-hidden="true">
    <defs>
        <filter id="sticker-outline" x="-0.12" y="-0.12" width="1.24" height="1.24" primitiveUnits="objectBoundingBox" color-interpolation-filters="sRGB">
            <x-sticker-edge-definition />
            <feMerge>
                <feMergeNode in="shadow" />
                <feMergeNode in="edge" />
                <feMergeNode in="SourceGraphic" />
            </feMerge>
        </filter>

        <filter id="sticker-manga" x="-0.12" y="-0.12" width="1.24" height="1.24" primitiveUnits="objectBoundingBox" color-interpolation-filters="sRGB">
            <x-sticker-manga-definition />
        </filter>

        <filter id="sticker-puffy" x="-0.12" y="-0.12" width="1.24" height="1.24" primitiveUnits="objectBoundingBox" color-interpolation-filters="sRGB">
            <feImage href="{{ $acrossRamp }}" x="-0.12" y="-0.12" width="1.24" height="1.24" preserveAspectRatio="none" result="across" />
            <feImage href="{{ $downRamp }}" x="-0.12" y="-0.12" width="1.24" height="1.24" preserveAspectRatio="none" result="down" />

            {{-- Height --}}
            <feColorMatrix in="SourceGraphic" type="matrix" values="0 0 0 0 0  0 0 0 0 0  0 0 0 0 0  0.2 0.3 0.1 0.4 0" />
            <feGaussianBlur stdDeviation="0.008" result="relief" />
            <feGaussianBlur in="SourceAlpha" stdDeviation="0.028" result="rise" />
            <feGaussianBlur in="SourceAlpha" stdDeviation="0.07" result="dome" />
            <feComposite in="rise" in2="dome" operator="arithmetic" k1="0" k2="0.5" k3="0.5" k4="0" />
            <feComposite in2="relief" operator="arithmetic" k1="0" k2="0.93" k3="0.07" k4="0" result="height" />

            {{-- Slopes --}}
            <feOffset in="height" dx="0.018" result="heightAcross" />
            <feComposite in="height" in2="heightAcross" operator="arithmetic" k1="0" k2="2.6" k3="-2.6" k4="0.5" />
            <feGaussianBlur stdDeviation="0.007" result="slopeAcross" />
            <feOffset in="height" dy="0.018" result="heightDown" />
            <feComposite in="height" in2="heightDown" operator="arithmetic" k1="0" k2="2.6" k3="-2.6" k4="0.5" />
            <feGaussianBlur stdDeviation="0.007" result="slopeDown" />

            {{-- Shade --}}
            <feComposite in="slopeAcross" in2="slopeDown" operator="arithmetic" k1="0" k2="0.684" k3="0.798" k4="-0.241" data-sticker-light="shade" />
            <feColorMatrix type="matrix" values="0 0 0 1 0  0 0 0 1 0  0 0 0 1 0  0 0 0 0 1" />
            <feComponentTransfer result="shade">
                <feFuncR type="table" tableValues="0.05 0.24 0.5 0.64 0.74" />
                <feFuncG type="table" tableValues="0.03 0.22 0.5 0.64 0.74" />
                <feFuncB type="table" tableValues="0.1 0.28 0.5 0.66 0.78" />
            </feComponentTransfer>
            <feBlend in="shade" in2="SourceGraphic" mode="hard-light" result="body" />
            <feComponentTransfer in="rise" result="rim">
                <feFuncA type="table" tableValues="0.5 0.5 0.5 0.5 0.5 0.42 0.22 0.08 0 0 0" />
            </feComponentTransfer>
            <feFlood flood-color="#05030c" />
            <feComposite in2="rim" operator="in" result="rimShade" />

            {{-- Gloss --}}
            <feComposite in="slopeAcross" in2="across" operator="arithmetic" k1="0" k2="0.9" k3="-0.8" k4="0.252" data-sticker-light="glossAcross" result="facingAcross" />
            <feComposite in="slopeDown" in2="down" operator="arithmetic" k1="0" k2="0.9" k3="-0.8" k4="0.219" data-sticker-light="glossDown" result="facingDown" />
            <feComponentTransfer in="facingAcross" result="glossAcross">
                <feFuncA type="table" tableValues="{{ $peak(0.03, 0.035) }}" />
            </feComponentTransfer>
            <feComponentTransfer in="facingDown" result="glossDown">
                <feFuncA type="table" tableValues="{{ $peak(0.03, 0.035) }}" />
            </feComponentTransfer>
            <feComposite in="glossAcross" in2="glossDown" operator="arithmetic" k1="0.82" k2="0" k3="0" k4="0" />
            <feGaussianBlur stdDeviation="0.003" result="gloss" />
            <feComponentTransfer in="facingAcross" result="hazeAcross">
                <feFuncA type="table" tableValues="{{ $peak(0.15) }}" />
            </feComponentTransfer>
            <feComponentTransfer in="facingDown" result="hazeDown">
                <feFuncA type="table" tableValues="{{ $peak(0.15) }}" />
            </feComponentTransfer>
            <feComposite in="hazeAcross" in2="hazeDown" operator="arithmetic" k1="0.2" k2="0" k3="0" k4="0" result="haze" />

            {{-- Reflection --}}
            <feComposite in="slopeAcross" in2="across" operator="arithmetic" k1="0" k2="0.9" k3="-0.8" k4="0.738" data-sticker-light="reflectionAcross" />
            <feComponentTransfer result="reflectionAcross">
                <feFuncA type="table" tableValues="{{ $peak(0.05, 0.02) }}" />
            </feComponentTransfer>
            <feComposite in="slopeDown" in2="down" operator="arithmetic" k1="0" k2="0.9" k3="-0.8" k4="0.786" data-sticker-light="reflectionDown" />
            <feComponentTransfer result="reflectionDown">
                <feFuncA type="table" tableValues="{{ $peak(0.05, 0.02) }}" />
            </feComponentTransfer>
            <feComposite in="reflectionAcross" in2="reflectionDown" operator="arithmetic" k1="0.35" k2="0" k3="0" k4="0" result="reflection" />

            <feMerge result="shine">
                <feMergeNode in="haze" />
                <feMergeNode in="reflection" />
                <feMergeNode in="gloss" />
            </feMerge>
            <feFlood flood-color="#ffffff" />
            <feComposite in2="shine" operator="in" result="light" />
            <feMerge>
                <feMergeNode in="body" />
                <feMergeNode in="rimShade" />
                <feMergeNode in="light" />
            </feMerge>
            <feComposite in2="SourceAlpha" operator="in" result="sticker" />
            <feGaussianBlur in="SourceAlpha" stdDeviation="0.018" />
            <feOffset dy="0.02" />
            <feColorMatrix type="matrix" values="0 0 0 0 0  0 0 0 0 0  0 0 0 0 0  0 0 0 0.5 0" result="shadow" />
            <feMerge>
                <feMergeNode in="shadow" />
                <feMergeNode in="sticker" />
            </feMerge>
        </filter>

        <filter id="sticker-shiny" x="-0.12" y="-0.12" width="1.24" height="1.24" primitiveUnits="objectBoundingBox" color-interpolation-filters="sRGB">
            <x-sticker-edge-definition />
            <feMerge result="art">
                <feMergeNode in="edge" />
                <feMergeNode in="SourceGraphic" />
            </feMerge>

            {{-- Facets --}}
            <feImage href="{{ $acrossRamp }}" x="-0.12" y="-0.12" width="1.24" height="1.24" preserveAspectRatio="none" result="across" />
            <feImage href="{{ $downRamp }}" x="-0.12" y="-0.12" width="1.24" height="1.24" preserveAspectRatio="none" result="down" />
            <feImage href="{{ versioned_asset('images/patterns/foil_facets.webp') }}" x="-0.12" y="-0.12" width="1.24" height="1.24" preserveAspectRatio="none" result="facets" />
            <feColorMatrix in="facets" type="matrix" values="0 0 0 0 0  0 0 0 0 0  0 0 0 0 0  1 0 0 0 0" result="tiltAcross" />
            <feColorMatrix in="facets" type="matrix" values="0 0 0 0 0  0 0 0 0 0  0 0 0 0 0  0 1 0 0 0" result="tiltDown" />
            <feColorMatrix in="facets" type="matrix" values="0 0 0 0 0  0 0 0 0 0  0 0 0 0 0  0 0 1 0 0" />
            <feComponentTransfer result="strength">
                <feFuncA type="table" tableValues="0.3 0.36 0.42 0.5 0.62 1" />
            </feComponentTransfer>

            {{-- Foil --}}
            <feComposite in="tiltAcross" in2="across" operator="arithmetic" k1="0" k2="0.3" k3="-0.8" k4="0.75" data-sticker-light="foilAcross" />
            <feComponentTransfer result="reach">
                <feFuncA type="table" tableValues="{{ $peak(0.18, 0.16) }}" />
            </feComponentTransfer>
            <feComposite in="tiltDown" in2="down" operator="arithmetic" k1="0" k2="0.3" k3="-0.8" k4="0.75" data-sticker-light="foilDown" result="facingDown" />
            <feComponentTransfer in="facingDown" result="band">
                <feFuncA type="table" tableValues="{{ $peak(0.17, 0.04) }}" />
            </feComponentTransfer>
            <feComposite in="band" in2="reach" operator="in" />
            <feComposite in2="strength" operator="in" result="flash" />
            <feColorMatrix in="facingDown" type="matrix" values="0 0 0 1 0  0 0 0 1 0  0 0 0 1 0  0 0 0 0 1" />
            <feComponentTransfer result="rainbow">
                <feFuncR type="table" tableValues="{{ $rainbow->pluck(0)->implode(' ') }}" />
                <feFuncG type="table" tableValues="{{ $rainbow->pluck(1)->implode(' ') }}" />
                <feFuncB type="table" tableValues="{{ $rainbow->pluck(2)->implode(' ') }}" />
            </feComponentTransfer>
            <feComposite in="rainbow" in2="flash" operator="in" result="foil" />
            <feColorMatrix in="foil" type="matrix" values="1 0 0 0 0  0 1 0 0 0  0 0 1 0 0  0 0 0 0.75 0" result="tint" />
            <feBlend in="tint" in2="art" mode="multiply" result="tintedArt" />
            <feFlood flood-color="#000000" result="night" />
            <feMerge>
                <feMergeNode in="night" />
                <feMergeNode in="foil" />
            </feMerge>
            <feColorMatrix type="matrix" values="0.95 0.1 0.1 0 0  0.1 0.95 0.1 0 0  0.1 0.1 0.95 0 0  0 0 0 0 1" result="glow" />
            <feBlend in="glow" in2="tintedArt" mode="screen" />
            <feComposite in2="shape" operator="in" result="sticker" />
            <feMerge>
                <feMergeNode in="shadow" />
                <feMergeNode in="sticker" />
            </feMerge>
        </filter>
    </defs>
</svg>

<style>
    [data-sticker-effect="outline"] {
        filter: url(#sticker-outline);
    }
    [data-sticker-effect="manga"] {
        filter: url(#sticker-manga);
    }
    [data-sticker-large][data-sticker-effect="puffy"] {
        filter: url(#sticker-puffy);
    }
    [data-sticker-large][data-sticker-effect="shiny"] {
        filter: url(#sticker-shiny);
    }
    [data-glyph] {
        cursor: pointer;
    }
    [data-large-glyphs] {
        font-size: 3rem;
        line-height: 1.25;
    }
    [data-large-glyphs] img[data-emoji-token] {
        width: 3rem;
        height: 3rem;
    }
</style>
