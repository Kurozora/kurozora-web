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
        <div class="pt-4 pb-6" data-paginated="studios">
            <section class="mb-4 xl:safe-area-inset">
                <div>
                    <div class="flex gap-1 pl-4 pr-4">
                        <div class="flex flex-wrap items-center w-full">
                            <h1 class="text-2xl font-bold">{{ __('Studios') }}</h1>
                        </div>

                        <div class="flex flex-wrap flex-1 justify-end items-center w-full">
                        </div>
                    </div>

                    <x-search-bar :criteria="$criteria" :action="route('studios.index')">
                        <x-slot:rightBarButtonItems>
                            <x-square-link href="{{ route('studios.random') }}" wire:navigate>
                                @svg('dice', 'fill-current', ['aria-labelledby' => 'random studio', 'width' => '28'])
                            </x-square-link>
                        </x-slot:rightBarButtonItems>
                    </x-search-bar>
                </div>
            </section>

            <livewire:components.index-results
                :model="\App\Models\Studio::class"
                :query="$query"
                :search-types="$searchTypes"
                :empty-state="['image' => 'empty_anime_library.webp', 'alt' => 'Empty Studios Index', 'heading' => __('Studios Not Found'), 'description' => __('No studios found with the selected criteria.')]"
            />
        </div>
    </main>
</x-base-layout>
