<x-base-layout>
    <x-slot:title>
        {{ __('Live Action') }} | {!! $person->full_name !!}
    </x-slot:title>

    <x-slot:description>
        {{ __('Discover the extensive list of live action titles :x has worked on only on :y, the largest, free online anime, manga, game & music database in the world.', ['x' => $person->full_name, 'y' => config('app.name')]) }}
    </x-slot:description>

    <x-slot:meta>
        <meta property="og:title" content="{{ __('Live Action') }} | {{ $person->full_name }} — {{ config('app.name') }}" />
        <meta property="og:description" content="{{ __('Discover the extensive list of live action titles :x has worked on only on :y, the largest, free online anime, manga, game & music database in the world.', ['x' => $person->full_name, 'y' => config('app.name')]) }}" />
        <meta property="og:image" content="{{ $person->getFirstMediaFullUrl(\App\Enums\MediaCollection::Profile()) ?? asset('images/placeholders/person_poster.webp') }}" />
        <meta property="og:type" content="profile" />
        <meta property="og:profile:username" content="{{ $person->full_name }}" />
        <link rel="canonical" href="{{ canonical_url(route('people.live-action', $person)) }}">
    </x-slot:meta>

    <main>
        <div class="pb-6">
            <x-back-link
                :url="route('people.details', $person)"
                :label="$person->full_name"
                :title="__(':x’s Live Action', ['x' => $person->full_name])"
            />

            <livewire:components.related-list :parent="$person" relation="live-action" />
        </div>
    </main>
</x-base-layout>
