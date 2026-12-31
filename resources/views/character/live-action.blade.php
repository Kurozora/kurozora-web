<x-base-layout>
    <x-slot:title>
        {{ __('Live Action') }} | {!! $character->name !!}
    </x-slot:title>

    <x-slot:description>
        {{ __('Discover the extensive list of live action titles that :x appears in only on :y, the largest, free online anime, manga, game & music database in the world.', ['x' => $character->name, 'y' => config('app.name')]) }}
    </x-slot:description>

    <x-slot:meta>
        <meta property="og:title" content="{{ __('Live Action') }} | {{ $character->name }} — {{ config('app.name') }}" />
        <meta property="og:description" content="{{ __('Discover the extensive list of live action titles that :x appears in only on :y, the largest, free online anime, manga, game & music database in the world.', ['x' => $character->name, 'y' => config('app.name')]) }}" />
        <meta property="og:image" content="{{ $character->getFirstMediaFullUrl(\App\Enums\MediaCollection::Profile()) ?? asset('images/placeholders/person_poster.webp') }}" />
        <meta property="og:type" content="profile" />
        <meta property="og:profile:username" content="{{ $character->name }}" />
        <link rel="canonical" href="{{ canonical_url(route('characters.live-action', $character)) }}">
    </x-slot:meta>

    <main>
        <div class="pb-6">
            <x-back-link
                :url="route('characters.details', $character)"
                :label="$character->name"
                :title="__(':x’s Live Action', ['x' => $character->name])"
            />

            <livewire:components.related-list :parent="$character" relation="live-action" />
        </div>
    </main>
</x-base-layout>
