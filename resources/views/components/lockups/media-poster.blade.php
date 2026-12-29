@props(['model', 'kind', 'title' => null, 'compact' => false])

@php
    [$gameSize, $gameCorners] = $compact ? ['w-10 h-10', 'rounded-lg'] : ['w-28 h-28', 'rounded-3xl'];
    [$posterSize, $posterCorners] = $compact ? ['w-10', 'rounded-xs'] : ['w-28 h-40', 'rounded-lg'];
    $title ??= $model->title;
    $posterMedia = $model->getFirstMedia(\App\Enums\MediaCollection::Poster);
    $backgroundColorStyle = $posterMedia?->cssColorDeclarations('background-color', 'background_color') ?? 'background-color: var(--bg-secondary-color);';
    $fillStyle = $posterMedia?->cssColorDeclarations('fill', 'background_color') ?? 'fill: var(--bg-secondary-color);';
    $posterFullUrl = $posterMedia === null
        ? $model->getFirstMediaFullUrl(\App\Enums\MediaCollection::Poster())
        : ($posterMedia->getFullUrl() ?: null);
    $posterUrl = $posterFullUrl ?? asset('images/placeholders/anime_poster.webp');
    $posterSrcset = $posterMedia?->srcset($posterFullUrl);
@endphp

@switch($kind)
    @case(\App\Enums\UserLibraryKind::Game)
        <picture
            class="relative shrink-0 {{ $gameSize }} {{ $gameCorners }} overflow-hidden"
            style="{{ $backgroundColorStyle }}"
        >
            <img class="w-full h-full object-cover lazyload" data-sizes="auto" data-src="{{ $posterUrl }}" @if ($posterSrcset) data-srcset="{{ $posterSrcset }}" @endif alt="{{ $title }} Poster" title="{{ $title }}">

            <div class="absolute top-0 left-0 h-full w-full border border-solid border-black/20 {{ $gameCorners }}"></div>
        </picture>
        @break
    @case(\App\Enums\UserLibraryKind::Manga)
        <x-book-cover :class="$posterSize" style="aspect-ratio: 112 / 160;" :fill-style="$fillStyle">
            <img
                class="h-full w-full object-cover lazyload"
                style="{{ $backgroundColorStyle }}"
                data-sizes="auto"
                data-src="{{ $posterUrl }}"
                @if ($posterSrcset) data-srcset="{{ $posterSrcset }}" @endif
                alt="{{ $title }} Poster"
                title="{{ $title }}"
            >
        </x-book-cover>
        @break
    @default
        <picture
            class="relative shrink-0 {{ $posterSize }} {{ $posterCorners }} overflow-hidden"
            style="aspect-ratio: 112 / 160; {{ $backgroundColorStyle }}"
        >
            <img class="w-full h-full object-cover lazyload" data-sizes="auto" data-src="{{ $posterUrl }}" @if ($posterSrcset) data-srcset="{{ $posterSrcset }}" @endif alt="{{ $title }} Poster" title="{{ $title }}">

            <div class="absolute top-0 left-0 h-full w-full border border-solid border-black/20 {{ $posterCorners }}"></div>
        </picture>
@endswitch
