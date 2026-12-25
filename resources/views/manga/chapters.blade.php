<x-base-layout>
    <x-slot:title>
        {{ __('Chapters') }} | {!! $manga->title !!}
    </x-slot:title>

    <x-slot:description>
        {{ __('Discover all chapters of :x only on :y, the largest, free online anime, manga, game & music database in the world.', ['x' => $manga->title, 'y' => config('app.name')]) }}
    </x-slot:description>

    <x-slot:meta>
        <meta property="og:title" content="{{ __('Chapters') }} | {{ $manga->title }} — {{ config('app.name') }}" />
        <meta property="og:image" content="{{ $manga->getFirstMediaFullUrl(\App\Enums\MediaCollection::Poster()) ?? asset('images/placeholders/anime_poster.webp') }}" />
        <link rel="canonical" href="{{ canonical_url(route('manga.chapters', $manga)) }}">
    </x-slot:meta>

    <main>
        <div class="pb-6">
            <x-back-link
                :url="route('manga.details', $manga)"
                :label="$manga->title"
                :title="__(':x Chapters', ['x' => $manga->title])"
            >
                @can('contribute')
                    <x-slot:actions>
                        <x-simple-link class="text-sm" href="{{ route('manga.chapters.create', $manga) }}" wire:navigate>{{ __('Add Chapter') }}</x-simple-link>
                    </x-slot:actions>
                @endcan
            </x-back-link>

            <livewire:manga.chapters :manga="$manga" />
        </div>
    </main>
</x-base-layout>
