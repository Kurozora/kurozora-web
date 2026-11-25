@props(['source', 'srcset' => null, 'lazy' => false])

@php
    $lazy = $lazy || !empty($srcset);
@endphp

<div {{ $attributes->merge(['class' => 'hidden background-extension xl:block']) }} aria-hidden="true">
    <img
        class="background-extension-mirror{{ $lazy ? ' lazyload' : '' }}"
        @if ($lazy) data-sizes="auto" data-src="{{ $source }}" @if (!empty($srcset)) data-srcset="{{ $srcset }}" @endif @else src="{{ $source }}" @endif
        alt=""
        decoding="async"
    >

    <div class="background-extension-blur"></div>
    <div class="background-extension-blur"></div>
    <div class="background-extension-blur"></div>
    <div class="background-extension-blur"></div>
</div>
