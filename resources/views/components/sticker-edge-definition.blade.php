@php
    $radius = 0.03;

    // Firefox ignores filters with more than 64 steps.
    $offsets = collect([[14, 1], [6, 0.5]])->flatMap(fn (array $ring) => collect(range(1, $ring[0]))->map(fn (int $step) => [
        round($radius * $ring[1] * cos(2 * M_PI * $step / $ring[0]), 4),
        round($radius * $ring[1] * sin(2 * M_PI * $step / $ring[0]), 4),
    ]));
@endphp

@foreach ($offsets as [$x, $y])
    <feOffset in="SourceAlpha" dx="{{ $x }}" dy="{{ $y }}" result="copy{{ $loop->index }}" />
@endforeach
<feMerge>
    @foreach ($offsets as $offset)
        <feMergeNode in="copy{{ $loop->index }}" />
    @endforeach
    <feMergeNode in="SourceAlpha" />
</feMerge>
<feGaussianBlur stdDeviation="0.007" />
<feComponentTransfer result="shape">
    <feFuncA type="linear" slope="7" intercept="-3" />
</feComponentTransfer>
<feFlood flood-color="#ffffff" result="white" />
<feComposite in2="shape" operator="in" result="edge" />
<feGaussianBlur in="shape" stdDeviation="0.008" />
<feOffset dy="0.006" />
<feColorMatrix type="matrix" values="0 0 0 0 0  0 0 0 0 0  0 0 0 0 0  0 0 0 0.35 0" result="shadow" />
