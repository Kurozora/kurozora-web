@props(['image' => null, 'brand' => null, 'imageUrl' => null, 'size' => '28px'])

<div
    {{ $attributes->merge(['class' => 'bg-cover bg-no-repeat']) }}
    style="background-image: url('{{ $imageUrl ?? asset($brand ? 'images/brands/' . $brand . '.webp' : 'images/icons/' . $image . '.webp') }}'); height: {{ $size }}; width: {{ $size }};"
></div>
