@props(['image' => null, 'imageUrl' => null, 'size' => '28px'])

<div
    {{ $attributes->merge(['class' => 'bg-cover bg-no-repeat']) }}
    style="background-image: url('{{ $imageUrl ?? asset('images/static/settings/' . $image . '.webp') }}'); height: {{ $size }}; width: {{ $size }};"
></div>
