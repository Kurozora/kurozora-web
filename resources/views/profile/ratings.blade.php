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
        <div class="pb-6" data-paginated="ratings">
            <x-page-header :title="__(':x’s Ratings & Reviews', ['x' => $user->username])">
                <x-search-bar :criteria="$criteria" :action="route('profile.ratings', $user)" :has-field="false" :has-letters="false" />
            </x-page-header>

            <livewire:components.rating-list :user="$user" :query="$query" />
        </div>
    </main>
</x-base-layout>
