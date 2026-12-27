<x-base-layout>
    <x-slot:title>
        {{ __(':x Search', ['x' => config('app.name')]) }}
    </x-slot:title>

    <x-slot:description>
        {{ __('Search for anime, manga, games, characters, light novels, music, people, studios, and more…') }}
    </x-slot:description>

    <x-slot:meta>
        <meta property="og:title" content="{{ __(':x Search', ['x' => config('app.name')]) }} — {{ config('app.name') }}" />
        <meta property="og:description" content="{{ __('Search for anime, manga, games, characters, light novels, music, people, studios, and more…') }}" />
        <meta property="og:image" content="{{ asset('images/placeholders/episode_banner.webp') }}" />
        <meta property="og:type" content="website" />
        <meta property="twitter:title" content="{{ __(':x Search', ['x' => config('app.name')]) }} — {{ config('app.name') }}" />
        <meta property="twitter:description" content="{{ __('Search for anime, manga, games, characters, light novels, music, people, studios, and more…') }}" />
        <meta property="twitter:card" content="summary_large_image" />
        <meta property="twitter:image" content="{{ asset('images/promotional/social_preview_icon_only.webp') }}" />
        <meta property="twitter:image:alt" content="{{ __('Search for anime, manga, games, characters, light novels, music, people, studios, and more…') }}" />
        <link rel="canonical" href="{{ route('search.index') }}">
        <meta name="robots" content="noindex, nofollow">
        <x-misc.schema :data="$schema" />
    </x-slot:meta>

    <x-slot:styles>
        @vite(['resources/css/watch.css'])
    </x-slot:styles>

    <x-slot:scripts>
        @vite(['resources/js/gif.js', 'resources/js/markdown.js', 'resources/js/emoji.js', 'resources/js/watch.js'])
    </x-slot:scripts>

    <x-slot:appArgument>
        search
    </x-slot:appArgument>

    <main>
        <div class="pt-4 pb-6" data-paginated="search">
            <section class="mb-4 xl:safe-area-inset">
                <div class="flex gap-1 pl-4 pr-4" data-search-page-header>
                    <div class="flex flex-wrap items-center w-full">
                        <h1 class="text-2xl font-bold">{{ __('Search') }}</h1>
                    </div>

                    <div class="flex flex-wrap justify-end items-center w-full">
                    </div>
                </div>

                <div class="justify-between mt-4">
                    <x-search-bar id="search-page-bar" :criteria="$criteria" :action="route('search.index')" :scope="$scope">
                        <x-slot:rightBarButtonItems>
                            <div>
                                <x-select name="scope">
                                    @foreach (\App\Enums\SearchScope::asSelectArray() as $key => $value)
                                        <option value="{{ $key === \App\Enums\SearchScope::Kurozora ? '' : $key }}" @selected($scope === $key)>{{ __($value) }}</option>
                                    @endforeach
                                </x-select>
                            </div>
                        </x-slot:rightBarButtonItems>
                    </x-search-bar>
                </div>
            </section>

            @if ($entities !== null)
                <div class="xl:safe-area-inset">
                    <x-search.landing :entities="$entities" />
                </div>
            @elseif ($guestLibraryKind !== null)
                <livewire:components.guest-library :kind="$guestLibraryKind" results="components.search-results" :options="$results" />
            @else
                @livewire('components.search-results', $results)
            @endif
        </div>

        <x-feed.post-modals />
    </main>
</x-base-layout>
