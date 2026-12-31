@props(['image'])

<div {{ $attributes }} data-card-artwork="{{ $image['shape'] }}">
    @if ($image['shape'] === 'book')
        <x-book-cover class="w-full">
            <img src="{{ $image['url'] }}" alt="" style="width: 112px; height: 160px;">
        </x-book-cover>
    @elseif ($image['shape'] === 'film')
        <x-film-cover class="w-full">
            <img src="{{ $image['url'] }}" alt="" style="width: 112px; height: 160px; object-position: {{ $image['position'] }};">
        </x-film-cover>
    @else
        <img src="{{ $image['url'] }}" alt="" style="object-position: {{ $image['position'] }};">
    @endif

    <div class="absolute inset-0"></div>
</div>
