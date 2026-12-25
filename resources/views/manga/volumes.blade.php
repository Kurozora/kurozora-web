<x-base-layout>
    <x-slot:title>
        {{ __('Volumes') }} | {!! $manga->title !!}
    </x-slot:title>

    <x-slot:description>
        {{ __('Discover all volumes of :x only on :y, the largest, free online anime, manga, game & music database in the world.', ['x' => $manga->title, 'y' => config('app.name')]) }}
    </x-slot:description>

    <x-slot:meta>
        <meta property="og:title" content="{{ __('Volumes') }} | {{ $manga->title }} — {{ config('app.name') }}" />
        <meta property="og:image" content="{{ $manga->getFirstMediaFullUrl(\App\Enums\MediaCollection::Poster()) ?? asset('images/placeholders/anime_poster.webp') }}" />
        <link rel="canonical" href="{{ canonical_url(route('manga.volumes', $manga)) }}">
    </x-slot:meta>

    <main>
        <div class="pb-6">
            <x-back-link
                :url="route('manga.details', $manga)"
                :label="$manga->title"
                :title="__(':x Volumes', ['x' => $manga->title])"
            />

            <livewire:manga.volumes :manga="$manga" :is-shelf="false" />
        </div>
    </main>
</x-base-layout>
