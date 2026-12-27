@props(['position' => 'absolute', 'edge' => 'top', 'tint' => true, 'height' => '130px', 'plateau' => '0px', 'bar' => true, 'solidHeight' => null, 'surface' => 'page'])

@php
    $position = match($position) {
        'fixed' => 'fixed',
        default => 'absolute'
    };
    $edgePosition = match($edge) {
        'bottom' => 'bottom-0',
        default => 'top-0'
    };
    $edgeDirection = match($edge) {
        'bottom' => 'edge-blur-bottom',
        default => 'edge-blur-top'
    };
    $gradient = match($edge) {
        'bottom' => 'from-transparent to-(--bg-blur-color)',
        default => 'from-(--bg-blur-color) to-transparent'
    };
    $solidStyle = match($surface) {
        'sidebar' => ' --edge-blur-solid-tint: var(--nav-tint);',
        'sheet' => ' --edge-blur-solid-color: var(--bg-secondary-color);',
        default => ''
    };
    $barStyle = $bar ? ' --edge-blur-solid-height: ' . ($solidHeight ?? 'calc(' . $plateau . ' + 0.75rem)') . ';' . $solidStyle : '';
@endphp

<div
    {{ $attributes->merge(['style' => 'height: ' . $height . '; --edge-blur-plateau: ' . $plateau . ';' . $barStyle, 'class' => 'edge-blur ' . $position . ' ' . $edgePosition . ' ' . $edgeDirection . ' left-0 w-full pointer-events-none overflow-hidden']) }}
    @if ($bar) data-scroll-edge-bar="{{ $edge }}" @endif
>
    <div class="edge-blur-layer"></div>

    <div class="edge-blur-layer"></div>

    <div class="edge-blur-layer"></div>

    @if ($tint)
        <div class="edge-blur-tint absolute inset-x-0 {{ $edgePosition }} h-full bg-linear-to-b {{ $gradient }}"></div>
    @endif
</div>
