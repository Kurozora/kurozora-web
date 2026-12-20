<x-base-layout>
    <x-slot:title>
        {{ __('People') }}
    </x-slot:title>

    <x-slot:description>
        {{ __('Discover the extensive list of people, voice actors, cast, and staff only on :x, the largest, free online anime, manga, game & music database in the world.', ['x' => config('app.name')]) }}
    </x-slot:description>

    <x-slot:meta>
        <meta property="og:title" content="{{ __('People') }} — {{ config('app.name') }}" />
        <meta property="og:description" content="{{ __('Discover an extensive list of people, voice actors, cast, and staff on :x, the largest, free online anime, manga, game & music database in the world.', ['x' => config('app.name')]) }}" />
        <meta property="og:image" content="{{ asset('images/promotional/social_preview_icon_only.webp') }}" />
        <meta property="og:type" content="website" />
        <link rel="canonical" href="{{ canonical_url(route('people.index')) }}">
    </x-slot:meta>

    <x-slot:appArgument>
        people
    </x-slot:appArgument>

    <main>
        <div class="pt-4 pb-6" data-paginated="people">
            <section class="mb-4 xl:safe-area-inset">
                <div>
                    <div class="flex gap-1 pl-4 pr-4">
                        <div class="flex flex-wrap items-center w-full">
                            <h1 class="text-2xl font-bold">{{ __('People') }}</h1>
                        </div>

                        <div class="flex flex-wrap flex-1 justify-end items-center w-full">
                            @can('contribute')
                                <x-simple-link class="whitespace-nowrap" href="{{ route('contributions.create.people') }}" wire:navigate>{{ __('Suggest a New Person') }}</x-simple-link>
                            @endcan
                        </div>
                    </div>

                    <x-search-bar :criteria="$criteria" :action="route('people.index')">
                        <x-slot:rightBarButtonItems>
                            <x-square-link href="{{ route('people.random') }}" wire:navigate>
                                @svg('dice', 'fill-current', ['aria-labelledby' => 'random person', 'width' => '28'])
                            </x-square-link>
                        </x-slot:rightBarButtonItems>
                    </x-search-bar>
                </div>
            </section>

            <livewire:components.index-results
                :model="\App\Models\Person::class"
                :query="$query"
                :search-types="$searchTypes"
                :empty-state="['image' => 'empty_anime_library.webp', 'alt' => 'Empty People Index', 'heading' => __('People Not Found'), 'description' => __('No people found with the selected criteria.')]"
            />
        </div>
    </main>
</x-base-layout>
