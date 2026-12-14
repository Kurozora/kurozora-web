@php
    $title = $video->videoable;

    $posterUrl = $title?->getFirstMediaFullUrl(\App\Enums\MediaCollection::Poster())
        ?? asset('images/placeholders/anime_poster.webp');
    $posterSrcset = $title?->getFirstMedia(\App\Enums\MediaCollection::Poster)?->srcset();

    $detailsUrl = $title instanceof \App\Models\Game
        ? route('games.details', $title)
        : route('anime.details', $title);

    $ratingAverage = $title?->mediaStat?->rating_average ?? 0;
@endphp

<div class="flex flex-col gap-2 min-w-0 grow">
    <div class="contents" wire:key="featured-trailer-{{ $video->id }}">
        <div class="flex flex-nowrap items-start gap-3">
            <picture class="relative shrink-0 bg-secondary rounded-lg overflow-hidden" style="width: 90px; aspect-ratio: 2 / 3;">
                <img class="w-full h-full object-cover lazyload" data-sizes="auto" data-src="{{ $posterUrl }}" @if ($posterSrcset) data-srcset="{{ $posterSrcset }}" @endif alt="{{ $title->title }}" title="{{ $title->title }}">
            </picture>

            <div class="flex flex-col gap-1 justify-between min-w-0 grow self-stretch">
                <div class="flex flex-col gap-1 min-w-0">
                    <a href="{{ $detailsUrl }}" wire:navigate>
                        <h2 class="text-2xl font-bold leading-tight line-clamp-2">{{ $title->title }}</h2>
                    </a>

                    <p class="text-sm leading-tight text-secondary line-clamp-1">{{ $video->getMetaLine() }}</p>

                    @if ($ratingAverage > 0)
                        <div class="flex items-center gap-1.5">
                            <p class="text-xs font-bold text-tint">{{ number_format($ratingAverage, 1) }}</p>

                            <x-star-rating-display :rating="$ratingAverage" star-size="sm" />
                        </div>
                    @endif
                </div>

                <div class="flex">
                    <x-library-button :model="$title" />
                </div>
            </div>
        </div>

        <p class="text-sm leading-normal text-secondary">{{ $title->synopsis }}</p>
    </div>
</div>
