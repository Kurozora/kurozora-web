<x-base-layout>
    <x-slot:title>
        {{ __('Characters') }}
    </x-slot:title>

    <x-slot:description>
        {{ __('Discover the extensive list of characters only on :x, the largest, free online anime, manga, game & music database in the world.', ['x' => config('app.name')]) }}
    </x-slot:description>

    <x-slot:meta>
        <meta property="og:title" content="{{ __('Characters') }} — {{ config('app.name') }}" />
        <meta property="og:description" content="{{ __('Discover the extensive list of characters only on :x, the largest, free online anime, manga, game & music database in the world.', ['x' => config('app.name')]) }}" />
        <meta property="og:image" content="{{ asset('images/promotional/social_preview_icon_only.webp') }}" />
        <meta property="og:type" content="website" />
        <link rel="canonical" href="{{ canonical_url(route('characters.index')) }}">
    </x-slot:meta>

    <x-slot:appArgument>
        characters
    </x-slot:appArgument>

    <main>
        <div class="pb-6" data-paginated="characters">
            <x-page-header :title="__('Characters')">
                <x-slot:actions>
                    @can('contribute')
                        <x-simple-link class="whitespace-nowrap" href="{{ route('contributions.create.characters') }}" wire:navigate>{{ __('Suggest a New Character') }}</x-simple-link>
                    @endcan
                </x-slot:actions>

                <x-search-bar :criteria="$criteria" :action="route('characters.index')">
                    <x-slot:rightBarButtonItems>
                        <x-square-link href="{{ route('characters.random') }}" wire:navigate>
                            @svg('dice', 'fill-current', ['aria-labelledby' => 'random character', 'width' => '28'])
                        </x-square-link>
                    </x-slot:rightBarButtonItems>
                </x-search-bar>
            </x-page-header>

            <livewire:components.index-results
                :model="\App\Models\Character::class"
                :query="$query"
                :empty-state="['image' => 'empty_anime_library.webp', 'alt' => 'Empty Characters Index', 'heading' => __('Characters Not Found'), 'description' => __('No characters found with the selected criteria.')]"
            />
        </div>
    </main>
</x-base-layout>
