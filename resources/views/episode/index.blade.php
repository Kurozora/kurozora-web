<x-base-layout>
    <x-slot:title>
        {{ __('Episodes') }}
    </x-slot:title>

    <x-slot:description>
        {{ __('Discover the extensive list of episodes only on :x, the largest, free online anime, manga, game & music database in the world.', ['x' => config('app.name')]) }}
    </x-slot:description>

    <x-slot:meta>
        <meta property="og:title" content="{{ __('Episodes') }} — {{ config('app.name') }}" />
        <meta property="og:description" content="{{ __('Discover the extensive list of episodes only on :x, the largest, free online anime, manga, game & music database in the world.', ['x' => config('app.name')]) }}" />
        <meta property="og:image" content="{{ asset('images/promotional/social_preview_icon_only.webp') }}" />
        <meta property="og:type" content="website" />
        <link rel="canonical" href="{{ canonical_url(route('episodes.index')) }}">
    </x-slot:meta>

    <x-slot:appArgument>
        episodes
    </x-slot:appArgument>

    <main>
        <div class="pb-6" data-paginated="episodes">
            <x-page-header :title="__('Episodes')">
                <x-search-bar :criteria="$criteria" :action="route('episodes.index')">
                    <x-slot:rightBarButtonItems>
                        <x-square-link href="{{ route('episodes.random') }}" wire:navigate>
                            @svg('dice', 'fill-current', ['aria-labelledby' => 'random episode', 'width' => '28'])
                        </x-square-link>
                    </x-slot:rightBarButtonItems>
                </x-search-bar>
            </x-page-header>

            <livewire:components.index-results
                :model="\App\Models\Episode::class"
                :query="$query"
                :empty-state="['image' => 'empty_anime_library.webp', 'alt' => 'Empty Episodes Index', 'heading' => __('Episodes Not Found'), 'description' => __('No episodes found with the selected criteria.')]"
            />
        </div>
    </main>
</x-base-layout>
