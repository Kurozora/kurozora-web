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
        <div class="pb-6" data-paginated="people">
            <x-page-header :title="__('People')">
                <x-slot:actions>
                    @can('contribute')
                        <x-simple-link class="whitespace-nowrap" href="{{ route('contributions.create.people') }}" wire:navigate>{{ __('Suggest a New Person') }}</x-simple-link>
                    @endcan
                </x-slot:actions>

                <x-search-bar :criteria="$criteria" :action="route('people.index')">
                    <x-slot:rightBarButtonItems>
                        <x-square-link href="{{ route('people.random') }}" wire:navigate>
                            @svg('dice', 'fill-current', ['aria-labelledby' => 'random person', 'width' => '28'])
                        </x-square-link>
                    </x-slot:rightBarButtonItems>
                </x-search-bar>
            </x-page-header>

            <livewire:components.index-results
                :model="\App\Models\Person::class"
                :query="$query"
                :empty-state="['image' => 'empty_anime_library.webp', 'alt' => 'Empty People Index', 'heading' => __('People Not Found'), 'description' => __('No people found with the selected criteria.')]"
            />
        </div>
    </main>
</x-base-layout>
