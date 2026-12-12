@props(['anime', 'width' => 80])

@php
    $posterMedia = $anime?->getFirstMedia(\App\Enums\MediaCollection::Poster);
    $posterUrl = $anime?->getFirstMediaFullUrl(\App\Enums\MediaCollection::Poster()) ?? asset('images/placeholders/anime_poster.webp');
    $posterSrcset = $posterMedia?->srcset();
    $backgroundColorStyle = $posterMedia?->cssColorDeclarations('background-color', 'background_color') ?? 'background-color: var(--bg-secondary-color);';
@endphp

<picture
    {{ $attributes->merge(['class' => 'relative block shrink-0 rounded-lg overflow-hidden']) }}
    style="width: {{ $width }}px; height: {{ $width * 3 / 2 }}px; {{ $backgroundColorStyle }}"
>
    <img class="w-full h-full object-cover lazyload" data-sizes="auto" data-src="{{ $posterUrl }}" @if ($posterSrcset) data-srcset="{{ $posterSrcset }}" @endif alt="{{ $anime?->title }} Poster" title="{{ $anime?->title }}">

    <div class="absolute top-0 left-0 h-full w-full border border-solid border-black/20 rounded-lg"></div>
</picture>
