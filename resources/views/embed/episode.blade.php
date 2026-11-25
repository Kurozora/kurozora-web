<x-layouts.embed>
    <x-slot:title>
        {!! __('Watch :x episode :y', ['x' => $anime?->title, 'y' => $episode->number_total]) !!} | {!! $episode->title !!}
    </x-slot:title>

    <x-slot:description>
        {{ __('Watch English subbed anime episodes for free.') }}
        {{ $episode->synopsis }}
    </x-slot:description>

    <x-slot:meta>
        <meta name="robots" content="noindex">

        <meta property="og:title" content="{{ __(':x episode :y', ['x' => $anime?->title, 'y' => $episode->number_total]) }} | {{ $episode->title }} — {{ config('app.name') }}" />
        <meta property="og:description" content="{{ $episode->synopsis ?? __('A community for anime fans with an extensive library of anime, manga, music, games, movies, specials, OVA, and ONA. Only on :x, the largest, free online anime, manga, game & music database in the world. Track, share and discover anime with friends.', ['x' => config('app.name')]) }}" />
        <meta property="og:image" content="{{ $episode->getFirstMediaFullUrl(\App\Enums\MediaCollection::Banner()) ?? asset('images/static/placeholders/episode_banner.webp') }}" />
        <meta property="og:type" content="video.episode" />
        <meta property="og:video:type" content="text/html">
        <meta property="video:series" content="{{ $anime?->title }}" />
        <meta property="og:video:url" content="{{ route('embed.episodes', $episode) }}">
        <meta property="og:video:height" content="1080">
        <meta property="og:video:width" content="1920">
        <meta property="video:duration" content="{{ $episode->duration }}" />
        <meta property="video:release_date" content="{{ $episode->started_at?->toIso8601String() }}" />
        <meta property="twitter:title" content="{{ $episode->title }} — {{ config('app.name') }}" />
        <meta property="twitter:description" content="{{ $episode->synopsis }}" />
        <meta property="twitter:card" content="summary_large_image" />
        <meta property="twitter:image" content="{{ $episode->getFirstMediaFullUrl(\App\Enums\MediaCollection::Banner()) ?? asset('images/static/promotional/social_preview_icon_only.webp') }}" />
        <meta property="twitter:image:alt" content="{{ $episode->synopsis }}" />
        <link rel="canonical" href="{{ route('embed.episodes', $episode) }}">
        <x-misc.schema :data="$schema" />
    </x-slot:meta>

    <x-slot:styles>
        @vite(['resources/css/watch.css', 'resources/css/chat.css'])
    </x-slot:styles>

    <x-slot:appArgument>
        episodes/{{ $episode->id }}
    </x-slot:appArgument>

    <x-slot:scripts>
        @vite(['resources/js/watch.js'])
    </x-slot:scripts>

    <main>
        <div style="height: 100vh; max-height: calc(100vh)">
            <div class="relative w-full h-full overflow-hidden z-0" style="{{ $episode->getFirstMedia(\App\Enums\MediaCollection::Banner)?->cssColorDeclarations('background-color', 'background_color') ?? 'background-color: var(--bg-secondary-color);' }}">
                <div class="relative w-full h-full overflow-hidden z-10">
                    @if (!empty($video))
                        <div
                            class="w-full h-full"
                            x-data="{ isPageLoaded: document.readyState === 'complete' }"
                            x-on:load.window="isPageLoaded = true"
                        >
                            <template x-if="isPageLoaded">
                                <div class="w-full h-full">
                                    {!! $video->getEmbed(['currentTime' => $timestamp]) !!}
                                </div>
                            </template>
                        </div>
                    @else
                        <x-picture
                            class="h-full"
                            style="{{ $episode->getFirstMedia(\App\Enums\MediaCollection::Banner)?->cssColorDeclarations('background-color', 'background_color') ?? 'background-color: var(--bg-secondary-color);' }}"
                        >
                            @php
                                $episodeBannerSrcset = $episode->getFirstMedia(\App\Enums\MediaCollection::Banner)?->srcset();
                            @endphp

                            <img class="w-full h-full aspect-video object-cover lazyload" data-sizes="auto" data-src="{{ $episode->getFirstMediaFullUrl(\App\Enums\MediaCollection::Banner()) ?? asset('images/static/placeholders/anime_banner.webp') }}" @if ($episodeBannerSrcset) data-srcset="{{ $episodeBannerSrcset }}" @endif alt="{{ $episode->title }} Banner" title="{{ $episode->title }}">
                        </x-picture>
                    @endif
                </div>
            </div>
        </div>
    </main>
</x-layouts.embed>
