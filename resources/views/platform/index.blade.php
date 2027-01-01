<x-base-layout>
    <x-slot:title>
        {{ __('Platforms') }}
    </x-slot:title>

    <x-slot:description>
        {{ __('Discover an extensive list of anime, manga, game & music platforms only on :x, the largest, free online anime, manga, game & music database in the world.', ['x' => config('app.name')]) }}
    </x-slot:description>

    <x-slot:meta>
        <meta property="og:title" content="{{ __('Platforms') }} — {{ config('app.name') }}" />
        <meta property="og:description" content="{{ __('An extensive list of anime, manga, game & music platforms only on :x, the largest, free online anime, manga, game & music database in the world.', ['x' => config('app.name')]) }}" />
        <meta property="og:image" content="{{ asset('images/promotional/social_preview_icon_only.webp') }}" />
        <meta property="og:type" content="website" />
        <link rel="canonical" href="{{ canonical_url(route('platforms.index')) }}">
    </x-slot:meta>

    <x-slot:appArgument>
        platforms
    </x-slot:appArgument>

    <main>
        <div class="pb-6" data-paginated="platforms">
            <x-page-header :title="__('Platforms')">
                <x-search-bar :criteria="$criteria" :action="route('platforms.index')">
                    <x-slot:rightBarButtonItems>
                        <x-square-link href="{{ route('platforms.random') }}" wire:navigate>
                            @svg('dice', 'fill-current', ['aria-labelledby' => 'random platform', 'width' => '28'])
                        </x-square-link>
                    </x-slot:rightBarButtonItems>
                </x-search-bar>
            </x-page-header>

            <livewire:components.index-results
                :model="\App\Models\Platform::class"
                :query="$query"
                :empty-state="['image' => 'empty_anime_library.webp', 'alt' => 'Empty Platforms Index', 'heading' => __('Platforms Not Found'), 'description' => __('No platforms found with the selected criteria.')]"
            />
        </div>
    </main>
</x-base-layout>
