<x-base-layout>
    <x-slot:title>
        {{ __('Songs') }}
    </x-slot:title>

    <x-slot:description>
        {{ __('Browse all songs and music on :x. Join the :x community and create your anime, manga and game list. Discover songs, episodes and read reviews and news!', ['x' => config('app.name')]) }}
    </x-slot:description>

    <x-slot:meta>
        <meta property="og:title" content="{{ __('Songs') }} — {{ config('app.name') }}" />
        <meta property="og:description" content="{{ __('Browse all songs and music on :x. Join the :x community and create your anime, manga and game list. Discover songs, episodes and read reviews and news!', ['x' => config('app.name')]) }}" />
        <meta property="og:image" content="{{ asset('images/promotional/social_preview_icon_only.webp') }}" />
        <meta property="og:type" content="website" />
        <link rel="canonical" href="{{ canonical_url(route('songs.index')) }}">
    </x-slot:meta>

    <main>
        <div class="pb-6" data-paginated="songs">
            <x-page-header :title="__('Songs')">
                <x-search-bar :criteria="$criteria" :action="route('songs.index')">
                    <x-slot:rightBarButtonItems>
                        <x-square-link href="{{ route('songs.random') }}" wire:navigate>
                            @svg('dice', 'fill-current', ['aria-labelledby' => 'random song', 'width' => '28'])
                        </x-square-link>
                    </x-slot:rightBarButtonItems>
                </x-search-bar>
            </x-page-header>

            <livewire:components.index-results
                :model="\App\Models\Song::class"
                :query="$query"
                :empty-state="['image' => 'empty_anime_library.webp', 'alt' => 'Empty Songs Index', 'heading' => __('Songs Not Found'), 'description' => __('No songs found with the selected criteria.')]"
            />
        </div>
    </main>
</x-base-layout>
