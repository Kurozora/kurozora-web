<x-base-layout>
    <x-slot:title>
        {{ __('Leaderboard') }}
    </x-slot:title>

    <x-slot:description>
        {{ __('Browse the highest-reputation users on :y. Join the :y community and create your anime, manga and game list. Discover songs, episodes and read reviews and news!', ['y' => config('app.name')]) }}
    </x-slot:description>

    <x-slot:meta>
        <meta property="og:title" content="{{ __('Leaderboard') }} — {{ config('app.name') }}" />
        <meta property="og:description" content="{{ __('Browse the highest-reputation users on :y. Join the :y community and create your anime, manga and game list. Discover songs, episodes and read reviews and news!', ['y' => config('app.name')]) }}" />
        <meta property="og:type" content="website" />
        <link rel="canonical" href="{{ canonical_url(route('leaderboards.reputation')) }}">
    </x-slot:meta>

    <x-slot:scripts>
        @vite(['resources/js/leaderboard.js'])
    </x-slot:scripts>

    <x-slot:appArgument>
        users?sort=reputation(most)
    </x-slot:appArgument>

    <main>
        <div class="pt-4 pb-6">
            <section class="mb-4 xl:safe-area-inset">
                <div class="flex gap-1 pl-4 pr-4">
                    <div class="flex flex-wrap items-center w-full">
                        <h1 class="text-2xl font-bold">{{ __('Leaderboard') }}</h1>
                    </div>

                    <div class="flex flex-wrap flex-1 justify-end items-center w-full">
                    </div>
                </div>
            </section>

            <livewire:components.reputation-leaderboard />
        </div>
    </main>
</x-base-layout>
