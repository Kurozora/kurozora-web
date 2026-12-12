@props(['entry', 'presenter'])

@foreach ($entry->viewings as $viewing)
    @php
        $episode = $presenter->episode($viewing);
        $bannerMedia = $episode?->getFirstMedia(\App\Enums\MediaCollection::Banner);
    @endphp

    <a class="flex items-center gap-3" style="height: 61px;" @if ($episode) href="{{ route('episodes.details', $episode) }}" wire:navigate @endif>
        <picture
            class="relative block shrink-0 rounded-lg overflow-hidden"
            style="width: 80px; height: 45px; {{ $bannerMedia?->cssColorDeclarations('background-color', 'background_color') ?? 'background-color: var(--bg-secondary-color);' }}"
        >
            <img class="w-full h-full object-cover lazyload" data-sizes="auto" data-src="{{ $episode?->getFirstMediaFullUrl(\App\Enums\MediaCollection::Banner()) ?? asset('images/placeholders/episode_banner.webp') }}" alt="{{ $episode?->title }} Banner" title="{{ $episode?->title }}">

            <div class="absolute top-0 left-0 h-full w-full border border-solid border-black/20 rounded-lg"></div>
        </picture>

        <span class="hidden md:block text-xs line-clamp-2">{{ $presenter->episodeTitle($viewing) }}</span>
    </a>
@endforeach
