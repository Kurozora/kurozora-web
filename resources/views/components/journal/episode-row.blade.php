@props(['viewing', 'presenter', 'showsUnknownDate' => true])

@php
    $episode = $presenter->episode($viewing);
    $bannerMedia = $episode?->getFirstMedia(\App\Enums\MediaCollection::Banner);
    $bannerSrcset = $bannerMedia?->srcset();
    $bannerUrl = $episode?->getFirstMediaFullUrl(\App\Enums\MediaCollection::Banner()) ?? asset('images/placeholders/episode_banner.webp');
    $detail = $presenter->viewingDetail($viewing, $showsUnknownDate);
    $hasLanes = isset($lanes);
@endphp

<div {{ $attributes->class(['flex', 'pl-4' => $hasLanes]) }}>
    {{ $lanes ?? '' }}

    <a
        @class(['flex flex-1 items-center gap-3 min-w-0 pr-4 pt-2 pb-2 hover:bg-tertiary', 'pl-2' => $hasLanes, 'pl-4' => !$hasLanes])
        @if ($episode) href="{{ route('episodes.details', $episode) }}" wire:navigate @endif
    >
        <picture
            class="relative block shrink-0 rounded-lg overflow-hidden"
            style="width: 80px; height: 45px; {{ $bannerMedia?->cssColorDeclarations('background-color', 'background_color') ?? 'background-color: var(--bg-secondary-color);' }}"
        >
            <img class="w-full h-full object-cover lazyload" data-sizes="auto" data-src="{{ $bannerUrl }}" @if ($bannerSrcset) data-srcset="{{ $bannerSrcset }}" @endif alt="{{ $episode?->title }} Banner" title="{{ $episode?->title }}">

            <div class="absolute top-0 left-0 h-full w-full border border-solid border-black/20 rounded-lg"></div>
        </picture>

        <div class="min-w-0">
            <p class="text-sm line-clamp-2">{{ $presenter->episodeTitle($viewing) }}</p>

            @if ($detail)
                <p class="text-xs text-secondary">{{ $detail }}</p>
            @endif
        </div>
    </a>
</div>
