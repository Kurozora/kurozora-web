<x-base-layout>
    <x-slot:title>
        {{ __('Live Action') }} | {!! $studio->name !!}
    </x-slot:title>

    <x-slot:description>
        {{ __('Discover the extensive list of live action titles by :x only on :y, the largest, free online anime, manga, game & music database in the world.', ['x' => $studio->name, 'y' => config('app.name')]) }}
    </x-slot:description>

    <x-slot:meta>
        <meta property="og:title" content="{{ __('Live Action') }} | {{ $studio->name }} — {{ config('app.name') }}" />
        <meta property="og:description" content="{{ __('Discover the extensive list of live action titles by :x only on :y, the largest, free online anime, manga, game & music database in the world.', ['x' => $studio->name, 'y' => config('app.name')]) }}" />
        <meta property="og:image" content="{{ $studio->getFirstMediaFullUrl(\App\Enums\MediaCollection::Profile()) ?? asset('images/placeholders/person_poster.webp') }}" />
        <meta property="og:type" content="profile" />
        <meta property="og:profile:username" content="{{ $studio->name }}" />
        <link rel="canonical" href="{{ canonical_url(route('studios.live-action', $studio)) }}">
    </x-slot:meta>

    <main>
        <div class="pb-6">
            <x-back-link
                :url="route('studios.details', $studio)"
                :label="$studio->name"
                :title="__(':x’s Live Action', ['x' => $studio->name])"
            />

            <livewire:components.related-list :parent="$studio" relation="live-action" />
        </div>
    </main>
</x-base-layout>
