<x-base-layout>
    <x-slot:title>
        {{ __('Episode Appearances') }} | {!! $character->name !!}
    </x-slot:title>

    <x-slot:description>
        {{ __('Discover the extensive list of episodes that :x appears in only on :y, the largest, free online anime, manga, game & music database in the world.', ['x' => $character->name, 'y' => config('app.name')]) }}
    </x-slot:description>

    <x-slot:meta>
        <meta property="og:title" content="{{ __('Episode Appearances') }} | {{ $character->name }} — {{ config('app.name') }}" />
        <meta property="og:description" content="{{ __('Discover the extensive list of episodes that :x appears in only on :y, the largest, free online anime, manga, game & music database in the world.', ['x' => $character->name, 'y' => config('app.name')]) }}" />
        <meta property="og:image" content="{{ $character->getFirstMediaFullUrl(\App\Enums\MediaCollection::Profile()) ?? asset('images/static/placeholders/character_poster.webp') }}" />
        <meta property="og:type" content="profile" />
        <meta property="og:profile:username" content="{{ $character->name }}" />
        <link rel="canonical" href="{{ route('characters.episodes', $character) }}">
    </x-slot:meta>

    <x-slot:appArgument>
        characters/{{ $character->id }}/episodes
    </x-slot:appArgument>

    <main>
        <div class="pb-6">
            <x-back-link
                :url="route('characters.details', $character)"
                :label="$character->name"
                :title="__(':x’s Episode Appearances', ['x' => $character->name])"
            />

            <section class="xl:safe-area-inset" data-paginated="episodes">
                <x-rows.episode-lockup :episodes="$episodes" :is-row="false" />

                <div class="mt-4 pl-4 pr-4">
                    {{ $episodes->links() }}
                </div>
            </section>
        </div>
    </main>
</x-base-layout>
