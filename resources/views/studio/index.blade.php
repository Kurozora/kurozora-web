<x-base-layout>
    <x-slot:title>
        {{ __('Studios') }}
    </x-slot:title>

    <x-slot:description>
        {{ __('Discover an extensive list of anime studios, producers, and networks only on :x, the largest, free online anime, manga, game & music database in the world.', ['x' => config('app.name')]) }}
    </x-slot:description>

    <x-slot:meta>
        <meta property="og:title" content="{{ __('Studios') }} — {{ config('app.name') }}" />
        <meta property="og:description" content="{{ __('An extensive list of anime studios, producers, and networks only on :x, the largest, free online anime, manga, game & music database in the world.', ['x' => config('app.name')]) }}" />
        <meta property="og:image" content="{{ asset('images/promotional/social_preview_icon_only.webp') }}" />
        <meta property="og:type" content="website" />
        <link rel="canonical" href="{{ canonical_url(route('studios.index')) }}">
    </x-slot:meta>

    <x-slot:appArgument>
        studios
    </x-slot:appArgument>

    <main>
        <div class="pb-6" data-paginated="studios">
            <x-page-header :title="__('Studios')">
                <x-search-bar :criteria="$criteria" :action="route('studios.index')">
                    <x-slot:rightBarButtonItems>
                        <x-square-link href="{{ route('studios.random') }}" wire:navigate>
                            @svg('dice', 'fill-current', ['aria-labelledby' => 'random studio', 'width' => '28'])
                        </x-square-link>
                    </x-slot:rightBarButtonItems>
                </x-search-bar>
            </x-page-header>

            <livewire:components.index-results
                :model="\App\Models\Studio::class"
                :query="$query"
                :empty-state="['image' => 'empty_anime_library.webp', 'alt' => 'Empty Studios Index', 'heading' => __('Studios Not Found'), 'description' => __('No studios found with the selected criteria.')]"
            />
        </div>
    </main>
</x-base-layout>
