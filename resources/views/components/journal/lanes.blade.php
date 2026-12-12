@props(['segments', 'laneCount', 'node' => null])

@php
    $laneX = fn (int $lane) => 'calc(10px + ' . $lane . ' * (100% - 20px) / ' . max($laneCount - 1, 1) . ')';
    $laneColor = fn (int $colorIndex) => \App\Support\Journal\JournalPresenter::laneColor($colorIndex);
    $nodeSizes = ['watched' => 10, 'started' => 11, 'completed' => 16, 'rewatch' => 10];
@endphp

<div {{ $attributes->merge(['class' => 'relative shrink-0']) }} style="width: min(30%, {{ 20 + max($laneCount - 1, 0) * 16 }}px);" aria-hidden="true">
    @foreach ($segments as $segment)
        @foreach (['top' => 'top: 0; height: 50%;', 'bottom' => 'top: 50%; height: 50%;'] as $half => $position)
            @if ($segment[$half])
                <span
                    class="absolute"
                    style="left: calc({{ $laneX($segment['lane']) }} - 1px); {{ $position }} border-left: {{ $segment[$half] === 'solid' ? '2.5px solid' : '2px dashed' }} {{ $laneColor($segment['colorIndex']) }};"
                ></span>
            @endif
        @endforeach
    @endforeach

    @if ($node)
        @php
            $color = $laneColor($node['colorIndex']);
            $size = $nodeSizes[$node['kind']];
            $nodeStyle = match ($node['kind']) {
                'started' => 'background-color: var(--bg-primary-color); border: 2.5px solid ' . $color . ';',
                'completed' => 'background-color: ' . $color . '; border: 2px solid ' . $color . '; box-shadow: inset 0 0 0 2px var(--bg-primary-color);',
                'rewatch' => 'background-color: var(--bg-primary-color); border: 2px dashed ' . $color . ';',
                default => 'background-color: ' . $color . '; box-shadow: 0 0 0 2px var(--bg-primary-color);',
            };
        @endphp

        <span
            class="absolute rounded-full"
            style="left: calc({{ $laneX($node['lane']) }} - {{ $size / 2 }}px); top: calc(50% - {{ $size / 2 }}px); width: {{ $size }}px; height: {{ $size }}px; {{ $nodeStyle }}"
        ></span>
    @endif
</div>
