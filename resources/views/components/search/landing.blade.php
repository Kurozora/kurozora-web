@props(['entities' => null])

<div class="flex flex-col gap-8">
    <section>
        <h2 class="pr-4 pb-3 pl-4 text-xl font-bold">{{ __('Discover') }}</h2>

        <div style="min-height: {{ \App\Support\DiscoverFeed::model() === \App\Models\Game::class ? '15.25rem' : '21rem' }};" data-search-discover>
            @if ($entities !== null)
                @include('search.partials.discover', ['entities' => $entities])
            @endif
        </div>
    </section>

    <section class="pr-4 pl-4">
        <h2 class="pb-3 text-xl font-bold">{{ __('Browse') }}</h2>

        <div class="grid gap-4" style="grid-template-columns: repeat(auto-fill, minmax(clamp(10rem, 20vw, 14rem), 1fr));">
            <x-search.browse-tile :href="route('schedule')" image="schedule" :title="__('Schedule')" />
            <x-search.browse-tile :href="route('museum.anime')" image="museum" :title="__('Museum')" />
            <x-search.browse-tile :href="route('manga.adapted')" image="adapted-to-anime" :title="__('Adapted to Anime')" />
            <x-search.browse-tile :href="route('anime.trailers')" image="trailers" :title="__('Trailers')" />
            <x-search.browse-tile :href="route('charts.index')" image="charts" :title="__('Top Charts')" />
            <x-search.browse-tile :href="route('anime.index')" image="anime" :title="__('Anime')" />
            <x-search.browse-tile :href="route('manga.index')" image="manga" :title="__('Manga')" />
            <x-search.browse-tile :href="route('novels.index')" image="novels" :title="__('Novels')" />
            <x-search.browse-tile :href="route('games.index')" image="games" :title="__('Games')" />
            <x-search.browse-tile :href="route('live-action.index')" image="live-action" :title="__('Live Action')" />
            <x-search.browse-tile :href="route('songs.index')" image="songs" :title="__('Songs')" />
            <x-search.browse-tile :href="route('episodes.index')" image="episodes" :title="__('Episodes')" />
            <x-search.browse-tile :href="route('characters.index')" image="characters" :title="__('Characters')" />
            <x-search.browse-tile :href="route('people.index')" image="people" :title="__('People')" />
            <x-search.browse-tile :href="route('studios.index')" image="studios" :title="__('Studios')" />

            @if (app()->isLocal())
                <x-search.browse-tile :href="route('platforms.index')" image="platforms" :title="__('Platforms')" />
            @endif
        </div>
    </section>
</div>
