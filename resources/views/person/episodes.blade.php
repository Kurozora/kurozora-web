<x-base-layout>
    <x-slot:title>
        {{ __('Episode Credits') }} | {!! $person->full_name !!}
    </x-slot:title>

    <x-slot:description>
        {{ __('Discover the extensive list of episodes :x has worked on only on :y, the largest, free online anime, manga, game & music database in the world.', ['x' => $person->full_name, 'y' => config('app.name')]) }}
    </x-slot:description>

    <x-slot:meta>
        <meta property="og:title" content="{{ __('Episode Credits') }} | {{ $person->full_name }} — {{ config('app.name') }}" />
        <meta property="og:description" content="{{ __('Discover the extensive list of episodes :x has worked on only on :y, the largest, free online anime, manga, game & music database in the world.', ['x' => $person->full_name, 'y' => config('app.name')]) }}" />
        <meta property="og:image" content="{{ $person->getFirstMediaFullUrl(\App\Enums\MediaCollection::Profile()) ?? asset('images/placeholders/person_poster.webp') }}" />
        <meta property="og:type" content="profile" />
        <meta property="og:profile:username" content="{{ $person->full_name }}" />
        <link rel="canonical" href="{{ canonical_url(route('people.episodes', $person)) }}">
    </x-slot:meta>

    <x-slot:appArgument>
        people/{{ $person->id }}/episodes
    </x-slot:appArgument>

    <main>
        <div class="pb-6">
            <x-back-link
                :url="route('people.details', $person)"
                :label="$person->full_name"
                :title="__(':x’s Episode Credits', ['x' => $person->full_name])"
            />

            <livewire:components.related-list :parent="$person" relation="episodes" />
        </div>
    </main>
</x-base-layout>
