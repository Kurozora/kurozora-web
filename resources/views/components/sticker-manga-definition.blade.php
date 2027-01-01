<x-sticker-edge-definition />
<feFlood flood-color="#111111" result="inkColor" />
<feComposite in="inkColor" in2="SourceAlpha" operator="in" result="black" />
<feColorMatrix in="SourceGraphic" type="matrix" values="0 0 0 0 0  0 0 0 0 0  0 0 0 0 0  0.38 0.47 0.15 0 0" result="brightness" />

{{-- Tone --}}
<feImage href="{{ versioned_asset('images/patterns/sticker_tone.webp') }}" x="0" y="0" width="1" height="1" preserveAspectRatio="none" result="dots" />
<feComponentTransfer in="brightness" result="levels">
    <feFuncA type="table" tableValues="0 0 0 0 0 0.3 0.45 0.5 0.54 0.6 0.64 0.67 0.76 1 1 1 1 1 1 1 1" />
</feComponentTransfer>
<feComposite in="levels" in2="dots" operator="arithmetic" k1="0" k2="12.6" k3="-9" k4="-1.3" result="light" />
<feComposite in="white" in2="light" operator="in" />
<feComposite in2="SourceAlpha" operator="in" result="paper" />

{{-- Lines --}}
<feGaussianBlur in="brightness" stdDeviation="0.014" result="surroundings" />
<feComponentTransfer in="surroundings" result="dark">
    <feFuncA type="linear" slope="-30" intercept="5.1" />
</feComponentTransfer>
<feComposite in="brightness" in2="surroundings" operator="arithmetic" k1="0" k2="-7" k3="7" k4="-0.75" result="lines" />
<feComposite in="inkColor" in2="lines" operator="in" />
<feComposite in2="dark" operator="out" />
<feComposite in2="SourceAlpha" operator="in" result="ink" />

{{-- Scratches --}}
<feGaussianBlur in="SourceAlpha" stdDeviation="0.008" />
<feComponentTransfer result="inside">
    <feFuncA type="linear" slope="6" intercept="-5" />
</feComponentTransfer>
<feComposite in="brightness" in2="surroundings" operator="arithmetic" k1="0" k2="-18" k3="18" k4="-0.6" result="lightLines" />
<feComposite in="white" in2="lightLines" operator="in" />
<feComposite in2="dark" operator="in" />
<feComposite in2="inside" operator="in" result="scratches" />

<feMerge>
    <feMergeNode in="shadow" />
    <feMergeNode in="edge" />
    <feMergeNode in="black" />
    <feMergeNode in="paper" />
    <feMergeNode in="ink" />
    <feMergeNode in="scratches" />
</feMerge>
