<x-base-layout>
    <x-slot:title>
        {{ __('Songs') }} | {!! $character->name !!}
    </x-slot:title>

    <x-slot:description>
        {{ __('Discover the songs :x sings only on :y, the largest, free online anime, manga, game & music database in the world.', ['x' => $character->name, 'y' => config('app.name')]) }}
    </x-slot:description>

    <x-slot:meta>
        <meta property="og:title" content="{{ __('Songs') }} | {{ $character->name }} — {{ config('app.name') }}" />
        <meta property="og:description" content="{{ __('Discover the songs :x sings only on :y, the largest, free online anime, manga, game & music database in the world.', ['x' => $character->name, 'y' => config('app.name')]) }}" />
        <meta property="og:image" content="{{ $character->getFirstMediaFullUrl(\App\Enums\MediaCollection::Profile()) ?? asset('images/placeholders/person_poster.webp') }}" />
        <meta property="og:type" content="profile" />
        <meta property="og:profile:username" content="{{ $character->name }}" />
        <link rel="canonical" href="{{ canonical_url(route('characters.songs', $character)) }}">
    </x-slot:meta>

    <x-slot:appArgument>
        characters/{{ $character->id }}/songs
    </x-slot:appArgument>

    <main>
        <div class="pb-6">
            <x-back-link
                :url="route('characters.details', $character)"
                :label="$character->name"
                :title="__('Songs by :x', ['x' => $character->name])"
            />

            <livewire:components.related-list :parent="$character" relation="songs" />
        </div>
    </main>
</x-base-layout>
