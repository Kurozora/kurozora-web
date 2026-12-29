@props(['decoration' => null, 'expression' => null, 'animated' => false])

@php
    $staticUrl = $decoration?->staticImageUrl();
    $url = $animated ? $decoration?->imageUrl() : $staticUrl;
    $hasStill = $animated && ($expression !== null || $url !== $staticUrl);
    $attributes = $attributes->merge(['class' => 'pointer-events-none', 'alt' => '', 'aria-hidden' => 'true', 'draggable' => 'false']);
@endphp

@if ($expression !== null)
    <img {{ $attributes }} x-bind:src="{{ $expression }}?.{{ $animated ? 'url' : 'staticUrl' }}" loading="lazy" @if ($hasStill) data-motion-artwork @endif>

    @if ($hasStill)
        <img {{ $attributes }} x-bind:src="{{ $expression }}?.staticUrl" loading="lazy" data-still-artwork>
    @endif
@elseif ($url)
    <img {{ $attributes }} src="{{ $url }}" loading="lazy" @if ($hasStill) data-motion-artwork @endif>

    @if ($hasStill)
        <img {{ $attributes }} src="{{ $staticUrl }}" loading="lazy" data-still-artwork>
    @endif
@endif
