<x-base-layout>
    <x-slot:title>
        {{ __('Seasons') }} | {!! $anime->title !!}
    </x-slot:title>

    <x-slot:description>
        {{ __('Discover all seasons of :x only on :y, the largest, free online anime, manga, game & music database in the world.', ['x' => $anime->title, 'y' => config('app.name')]) }}
    </x-slot:description>

    <x-slot:meta>
        <meta property="og:title" content="{{ __('Seasons') }} | {{ $anime->title }} — {{ config('app.name') }}" />
        <meta property="og:description" content="{{ __('Discover all seasons of :x on :y, the largest, free online anime, manga, game & music database in the world.', ['x' => $anime->title, 'y' => config('app.name')]) }}" />
        <meta property="og:image" content="{{ $anime->getFirstMediaFullUrl(\App\Enums\MediaCollection::Poster()) ?? asset('images/placeholders/anime_poster.webp') }}" />
        <meta property="og:type" content="video.tv_show" />
        <meta property="video:duration" content="{{ $anime->duration }}" />
        <meta property="video:release_date" content="{{ $anime->started_at?->toIso8601String() }}" />
        <link rel="canonical" href="{{ canonical_url(route('anime.seasons', $anime)) }}">
    </x-slot:meta>

    <x-slot:appArgument>
        anime/{{ $anime->id }}/seasons
    </x-slot:appArgument>

    <main>
        <div class="pb-6">
            <x-back-link
                :url="$anime->schemaUrl()"
                :label="$anime->title"
                :title="__(':x Seasons', ['x' => $anime->title])"
            />

            <livewire:components.title-list :title="$anime" list="seasons" />
        </div>
    </main>
</x-base-layout>
