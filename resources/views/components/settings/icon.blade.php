@props(['image' => null, 'brand' => null, 'imageUrl' => null, 'size' => '28px'])

@php
    $iconPath = 'images/icons/' . $image . (str_ends_with($image ?? '', '.webp') ? '' : '.svg');
@endphp

<div
    {{ $attributes->merge(['class' => 'bg-cover bg-no-repeat']) }}
    style="background-image: url('{{ $imageUrl ?? versioned_asset($brand ? 'images/brands/' . $brand . '.webp' : $iconPath) }}'); height: {{ $size }}; width: {{ $size }};"
></div>
