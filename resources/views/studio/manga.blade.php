<x-base-layout>
    <x-slot:title>
        Manga | {!! $studio->name !!}
    </x-slot:title>

    <x-slot:description>
        {{ __('Discover all of the latest anime, movies, specials, OVA and ONA by :x only on :y, the largest, free online anime, manga, game & music database in the world.', ['x' => $studio->name, 'y' => config('app.name')]) }}
    </x-slot:description>

    <x-slot:meta>
        <meta property="og:title" content="Manga | {{ $studio->name }} — {{ config('app.name') }}" />
        <meta property="og:description" content="{{ __('Discover all of the latest anime, movies, specials, OVA and ONA by :x on :y, the largest, free online anime, manga, game & music database in the world.', ['x' => $studio->name, 'y' => config('app.name')]) }}" />
        <meta property="og:image" content="{{ $studio->getFirstMediaFullUrl(\App\Enums\MediaCollection::Profile()) ?? asset('images/placeholders/person_poster.webp') }}" />
        <meta property="og:type" content="profile" />
        <meta property="og:profile:username" content="{{ $studio->name }}" />
        <link rel="canonical" href="{{ canonical_url(route('studios.manga', $studio)) }}">
    </x-slot:meta>

    <x-slot:appArgument>
        studios/{{ $studio->id }}/mangas
    </x-slot:appArgument>

    <main>
        <div class="pb-6">
            <x-back-link
                :url="route('studios.details', $studio)"
                :label="$studio->name"
                :title="__(':x’s Mangas', ['x' => $studio->name])"
            />

            <livewire:components.related-list :parent="$studio" relation="manga" />
        </div>
    </main>
</x-base-layout>
