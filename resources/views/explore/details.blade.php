@php
    $gridClass = match ($exploreCategory->type) {
        \App\Enums\ExploreCategoryTypes::Genres, \App\Enums\ExploreCategoryTypes::Themes => 'grid sm:grid-cols-2 lg:grid-cols-4 gap-4',
        default => '',
    };
@endphp

<x-base-layout>
    <x-slot:title>
        {!! $exploreCategory->title !!}
    </x-slot:title>

    <x-slot:description>
        @switch($exploreCategory->type)
            @case(\App\Enums\ExploreCategoryTypes::MostPopularShows)
            @case(\App\Enums\ExploreCategoryTypes::UpcomingShows)
            @case(\App\Enums\ExploreCategoryTypes::NewShows)
            @case(\App\Enums\ExploreCategoryTypes::RecentlyUpdateShows)
            @case(\App\Enums\ExploreCategoryTypes::Shows)
                {{ __('Explore the latest :x anime only on :y, the largest, free online anime, manga, game & music database in the world.', ['x' => $exploreCategory->title, 'y' => config('app.name')]) }} {{ $exploreCategory->description }}
                @break
            @case(\App\Enums\ExploreCategoryTypes::MostPopularLiteratures)
            @case(\App\Enums\ExploreCategoryTypes::UpcomingLiteratures)
            @case(\App\Enums\ExploreCategoryTypes::NewLiteratures)
            @case(\App\Enums\ExploreCategoryTypes::RecentlyUpdateLiteratures)
            @case(\App\Enums\ExploreCategoryTypes::Literatures)
                {{ __('Explore the latest :x manga only on :y, the largest, free online anime, manga, game & music database in the world.', ['x' => $exploreCategory->title, 'y' => config('app.name')]) }} {{ $exploreCategory->description }}
                @break
            @case(\App\Enums\ExploreCategoryTypes::MostPopularNovels)
            @case(\App\Enums\ExploreCategoryTypes::UpcomingNovels)
            @case(\App\Enums\ExploreCategoryTypes::NewNovels)
            @case(\App\Enums\ExploreCategoryTypes::RecentlyUpdateNovels)
            @case(\App\Enums\ExploreCategoryTypes::Novels)
                {{ __('Explore the latest :x novels only on :y, the largest, free online anime, manga, game & music database in the world.', ['x' => $exploreCategory->title, 'y' => config('app.name')]) }} {{ $exploreCategory->description }}
                @break
            @case(\App\Enums\ExploreCategoryTypes::MostPopularGames)
            @case(\App\Enums\ExploreCategoryTypes::UpcomingGames)
            @case(\App\Enums\ExploreCategoryTypes::NewGames)
            @case(\App\Enums\ExploreCategoryTypes::RecentlyUpdateGames)
            @case(\App\Enums\ExploreCategoryTypes::Games)
                {{ __('Explore the latest :x games only on :y, the largest, free online anime, manga, game & music database in the world.', ['x' => $exploreCategory->title, 'y' => config('app.name')]) }} {{ $exploreCategory->description }}
                @break
            @default
                {{ __('Explore the latest :x only on :y, the largest, free online anime, manga, game & music database in the world.', ['x' => $exploreCategory->title, 'y' => config('app.name')]) }} {{ $exploreCategory->description }}
        @endswitch
    </x-slot:description>

    <x-slot:meta>
        <meta property="og:title" content="{{ __('Explore') . ' ' . $exploreCategory->title }} — {{ config('app.name') }}" />
        <meta property="og:description" content="{{ __('Explore the latest :x category only on :y, the largest, free online anime, manga, game & music database in the world.', ['x' => $exploreCategory->title, 'y' => config('app.name')]) }} {{ $exploreCategory->description }}" />
        <meta property="og:image" content="{{ asset('images/promotional/social_preview_icon_only.webp') }}" />
        <meta property="og:type" content="website" />
        <meta property="twitter:title" content="{{ $exploreCategory->title }} — {{ config('app.name') }}" />
        <meta property="twitter:description" content="{{ $exploreCategory->description ?? __('A community for anime fans with an extensive library of anime, manga, music, games, movies, specials, OVA, and ONA. Only on :x, the largest, free online anime, manga, game & music database in the world. Track, share and discover anime with friends.', ['x' => config('app.name')]) }}" />
        <meta property="twitter:card" content="summary_large_image" />
        <meta property="twitter:image" content="{{ asset('images/promotional/social_preview_icon_only.webp') }}" />
        <meta property="twitter:image:alt" content="{{ $exploreCategory->description ?? __('A community for anime fans with an extensive library of anime, manga, music, games, movies, specials, OVA, and ONA. Only on :x, the largest, free online anime, manga, game & music database in the world. Track, share and discover anime with friends.', ['x' => config('app.name')]) }}" />
        <link rel="canonical" href="{{ route('explore.details', $exploreCategory) }}">
    </x-slot:meta>

    <x-slot:appArgument>
        explore/{{ $exploreCategory->id }}
    </x-slot:appArgument>

    <main>
        <div class="pt-4 pb-6">
            <section class="mb-4 xl:safe-area-inset">
                <div class="flex gap-1 pl-4 pr-4">
                    <div>
                        <h1 class="text-2xl font-bold">{{ $exploreCategory->title }}</h1>

                        <p class="text-secondary">{{ $exploreCategory->description }}</p>
                    </div>

                    <div class="flex flex-wrap flex-1 justify-end items-center w-full">
                    </div>
                </div>
            </section>

            @if ($items->count())
                <section class="mt-4 xl:safe-area-inset">
                    @switch($exploreCategory->type)
                        @case(\App\Enums\ExploreCategoryTypes::UpNextEpisodes)
                            <x-rows.episode-lockup :episodes="$items" :is-row="false" />
                            @break
                        @case(\App\Enums\ExploreCategoryTypes::MostPopularShows)
                        @case(\App\Enums\ExploreCategoryTypes::UpcomingShows)
                        @case(\App\Enums\ExploreCategoryTypes::NewShows)
                        @case(\App\Enums\ExploreCategoryTypes::RecentlyUpdateShows)
                        @case(\App\Enums\ExploreCategoryTypes::RecentlyFinishedShows)
                        @case(\App\Enums\ExploreCategoryTypes::ContinuingShows)
                        @case(\App\Enums\ExploreCategoryTypes::ShowsSeason)
                        @case(\App\Enums\ExploreCategoryTypes::Shows)
                            <x-rows.small-lockup :animes="$items" :is-row="false" />
                            @break
                        @case(\App\Enums\ExploreCategoryTypes::MostPopularLiteratures)
                        @case(\App\Enums\ExploreCategoryTypes::UpcomingLiteratures)
                        @case(\App\Enums\ExploreCategoryTypes::NewLiteratures)
                        @case(\App\Enums\ExploreCategoryTypes::RecentlyUpdateLiteratures)
                        @case(\App\Enums\ExploreCategoryTypes::RecentlyFinishedLiteratures)
                        @case(\App\Enums\ExploreCategoryTypes::ContinuingLiteratures)
                        @case(\App\Enums\ExploreCategoryTypes::LiteraturesSeason)
                        @case(\App\Enums\ExploreCategoryTypes::Literatures)
                        @case(\App\Enums\ExploreCategoryTypes::MostPopularNovels)
                        @case(\App\Enums\ExploreCategoryTypes::UpcomingNovels)
                        @case(\App\Enums\ExploreCategoryTypes::NewNovels)
                        @case(\App\Enums\ExploreCategoryTypes::RecentlyUpdateNovels)
                        @case(\App\Enums\ExploreCategoryTypes::RecentlyFinishedNovels)
                        @case(\App\Enums\ExploreCategoryTypes::ContinuingNovels)
                        @case(\App\Enums\ExploreCategoryTypes::NovelsSeason)
                        @case(\App\Enums\ExploreCategoryTypes::Novels)
                            <x-rows.small-lockup :mangas="$items" :is-row="false" />
                            @break
                        @case(\App\Enums\ExploreCategoryTypes::MostPopularGames)
                        @case(\App\Enums\ExploreCategoryTypes::UpcomingGames)
                        @case(\App\Enums\ExploreCategoryTypes::NewGames)
                        @case(\App\Enums\ExploreCategoryTypes::RecentlyUpdateGames)
                        @case(\App\Enums\ExploreCategoryTypes::GamesSeason)
                        @case(\App\Enums\ExploreCategoryTypes::Games)
                            <x-rows.small-lockup :games="$items" :is-row="false" />
                            @break
                        @case(\App\Enums\ExploreCategoryTypes::LiveActions)
                        @case(\App\Enums\ExploreCategoryTypes::MostPopularLiveActions)
                        @case(\App\Enums\ExploreCategoryTypes::UpcomingLiveActions)
                        @case(\App\Enums\ExploreCategoryTypes::NewLiveActions)
                        @case(\App\Enums\ExploreCategoryTypes::RecentlyUpdateLiveActions)
                        @case(\App\Enums\ExploreCategoryTypes::RecentlyFinishedLiveActions)
                        @case(\App\Enums\ExploreCategoryTypes::ContinuingLiveActions)
                        @case(\App\Enums\ExploreCategoryTypes::LiveActionsSeason)
                            <x-rows.small-lockup :live-actions="$items" :is-row="false" />
                            @break
                        @case(\App\Enums\ExploreCategoryTypes::Genres)
                            <section class="{{ $gridClass }}">
                                @foreach ($items as $categoryItem)
                                    <x-lockups.genre-lockup :genre="$categoryItem" />
                                @endforeach
                            </section>
                            @break
                        @case(\App\Enums\ExploreCategoryTypes::Themes)
                            <section class="{{ $gridClass }}">
                                @foreach ($items as $categoryItem)
                                    <x-lockups.theme-lockup :theme="$categoryItem" />
                                @endforeach
                            </section>
                            @break
                        @case(\App\Enums\ExploreCategoryTypes::Characters)
                            <x-rows.character-lockup :characters="$items" :is-row="false" />
                            @break
                        @case(\App\Enums\ExploreCategoryTypes::People)
                            <x-rows.person-lockup :people="$items" :is-row="false" />
                            @break
                        @case(\App\Enums\ExploreCategoryTypes::Songs)
                            <x-rows.music-lockup :media-songs="$items" :show-episodes="false" :show-model="true" :is-row="false" />
                            @break
                        @case(\App\Enums\ExploreCategoryTypes::ReCAP)
                            <x-rows.recap-lockup :recaps="$items" :is-row="false" />
                            @break
                        @default
                            @if (app()->isLocal())
                                {{ 'Unhandled type: ' . $exploreCategory->type }}
                            @endif
                    @endswitch
                </section>
            @endif
        </div>
    </main>
</x-base-layout>
