@props(['image' => null, 'brand' => null, 'imageUrl' => null, 'size' => '28px'])

@php
    $iconPath = $brand ? 'images/brands/' . $brand : 'images/icons/' . $image;
    $iconPath .= str_ends_with($iconPath, '.webp') ? '' : '.svg';
@endphp

<div
    {{ $attributes->merge(['class' => 'bg-cover bg-no-repeat']) }}
    style="background-image: url('{{ $imageUrl ?? versioned_asset($iconPath) }}'); height: {{ $size }}; width: {{ $size }};"
></div>
