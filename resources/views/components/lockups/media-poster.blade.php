@props(['model', 'kind', 'title' => null, 'compact' => false, 'variant' => 'standard'])

@php
    $size = match (true) {
        $variant === 'library' => '',
        $kind == \App\Enums\UserLibraryKind::Game => $compact ? 'w-10 h-10' : 'w-28 h-28',
        default => $compact ? 'w-10' : 'w-28 h-40',
    };
    $title ??= $model->title;
    $posterMedia = $model->getFirstMedia(\App\Enums\MediaCollection::Poster);
    $backgroundStyle = $posterMedia?->cssColorDeclarations('background-color', 'background_color') ?? 'background-color: var(--bg-secondary-color);';
    $fillStyle = $posterMedia?->cssColorDeclarations('fill', 'background_color') ?? 'fill: var(--bg-secondary-color);';
    $posterFullUrl = $posterMedia === null
        ? $model->getFirstMediaFullUrl(\App\Enums\MediaCollection::Poster())
        : ($posterMedia->getFullUrl() ?: null);
    $posterUrl = $posterFullUrl ?? asset('images/placeholders/anime_poster.webp');
    $posterSrcset = $posterMedia?->srcset($posterFullUrl);
@endphp

<x-media-artwork {{ $attributes->class([$size]) }} :kind="$kind" :background-style="$backgroundStyle" :fill-style="$fillStyle" :variant="$variant">
    <img class="w-full h-full object-cover lazyload" data-sizes="auto" data-src="{{ $posterUrl }}" @if ($posterSrcset) data-srcset="{{ $posterSrcset }}" @endif alt="{{ $title }} Poster" title="{{ $title }}">
</x-media-artwork>
