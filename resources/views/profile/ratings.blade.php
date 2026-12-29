<x-base-layout>
    <x-slot:title>
        {{ __(':x’s Ratings & Reviews', ['x' => $user->username]) }}
    </x-slot:title>

    <x-slot:description>
        {{ __('Browse :x’s ratings and reviews on :y. Join the :y community and create your anime, manga and game list. Discover songs, episodes and read reviews and news!', ['x' => $user->username, 'y' => config('app.name')]) }}
    </x-slot:description>

    <x-slot:meta>
        <meta property="og:title" content="{{ __(':x’s Ratings & Reviews', ['x' => $user->username]) }} — {{ config('app.name') }}" />
        <meta property="og:description" content="{{ __('Browse :x’s ratings and reviews on :y. Join the :y community and create your anime, manga and game list. Discover songs, episodes and read reviews and news!', ['x' => $user->username, 'y' => config('app.name')]) }}" />
        <meta property="og:image" content="{{ $user->getFirstMediaFullUrl(\App\Enums\MediaCollection::Profile()) }}" />
        <meta property="og:type" content="website" />
        <link rel="canonical" href="{{ canonical_url(route('profile.ratings', $user)) }}">
    </x-slot:meta>

    <x-slot:appArgument>
        users/{{ $user->id }}/ratings
    </x-slot:appArgument>

    <main>
        <div class="pt-4 pb-6" data-paginated="ratings">
            <section class="mb-4 xl:safe-area-inset">
                <form method="get" action="{{ route('profile.ratings', $user) }}" data-search-bar>
                    <div class="flex gap-1 pl-4 pr-4">
                        <div class="flex flex-wrap items-center w-full">
                            <h1 class="text-2xl font-bold">{{ __(':x’s Ratings & Reviews', ['x' => $user->username]) }}</h1>
                        </div>

                        <div class="flex flex-1 gap-1 justify-end items-center w-full">
                            <x-spinner :wire-loading-enabled="false" hidden data-loading />

                            <x-search-order-dropdown :criteria="$criteria" :has-letters="false" />

                            <x-search-filter-sheet :criteria="$criteria" />
                        </div>
                    </div>

                    <x-search-type-row :criteria="$criteria" />
                </form>
            </section>

            <livewire:components.rating-list :user="$user" :query="$query" :search-types="$searchTypes" />
        </div>
    </main>
</x-base-layout>
