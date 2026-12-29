<x-base-layout>
    <x-slot:title>
        {!! $platform->name !!}
    </x-slot:title>

    <x-slot:description>
        {{ $platform->synopsis }}
    </x-slot:description>

    <x-slot:meta>
        <meta property="og:title" content="{{ $platform->name }} — {{ config('app.name') }}" />
        <meta property="og:description" content="{{ $platform->synopsis ?? __('A community for anime fans with an extensive library of anime, manga, music, games, movies, specials, OVA, and ONA. Only on :x, the largest, free online anime, manga, game & music database in the world. Track, share and discover anime with friends.', ['x' => config('app.name')]) }}" />
        <meta property="og:image" content="{{ $platform->getFirstMediaFullUrl(\App\Enums\MediaCollection::Profile()) ?? asset('images/placeholders/person_poster.webp') }}" />
        <meta property="og:type" content="profile" />
        <meta property="og:profile:username" content="{{ $platform->name }}" />
        <link rel="canonical" href="{{ route('platforms.details', $platform) }}">
    </x-slot:meta>

    <x-slot:appArgument>
        platforms/{{ $platform->id }}
    </x-slot:appArgument>

    <main>
        <div class="pb-6">
            <section
                class="flex items-center justify-center relative pt-10 pb-10 pl-4 pr-4"
                style="height: 24rem; {{ $platform->getFirstMedia(\App\Enums\MediaCollection::Profile)?->cssColorDeclarations('background-color', 'background_color') ?? 'background-color: var(--bg-secondary-color);' }}"
            >
                <x-edge-blur edge="bottom" :bar="false" />

                <div class="relative xl:safe-area-inset">
                    <div class="flex flex-col flex-wrap text-center items-center">
                        <picture
                            class="relative aspect-square rounded-full overflow-hidden"
                            style="height: 176px; {{ $platform->getFirstMedia(\App\Enums\MediaCollection::Profile)?->cssColorDeclarations('background-color', 'background_color') ?? 'background-color: var(--bg-secondary-color);' }}"
                        >
                            <img class="w-full h-full object-cover lazyload" data-sizes="auto" data-src="{{ $platform->getFirstMediaFullUrl(\App\Enums\MediaCollection::Profile()) ?? asset('images/placeholders/studio_profile.webp') }}" alt="{{ $platform->name }} Profile" title="{{ $platform->name }}">

                            <div class="absolute top-0 left-0 h-full w-full border-2 border-solid border-black/20 rounded-full"></div>
                        </picture>
                    </div>
                </div>

                <div class="absolute bottom-0 left-0 mb-4 ml-4 xl:safe-area-inset">
                    <div class="flex gap-2">
                        <p class="text-3xl font-bold">{{ $platform->name }}</p>

                        @can('edit-catalog')
                            <x-circle-link href="{{ route('platforms.edit', $platform) }}" rel="nofollow" :title="__('Edit')" wire:navigate>
                                @svg('pencil', 'fill-current', ['width' => '44'])
                            </x-circle-link>

                            <x-circle-link href="{{ route('platforms.history', $platform) }}" rel="nofollow" :title="__('History')" wire:navigate>
                                @svg('list_bullet_rectangle', 'fill-current', ['width' => '44'])
                            </x-circle-link>
                        @endcan
                    </div>

                    @if (!empty($platform->started_at))
                        <p class="text-lg">{{ __('Released on :x', ['x' => $platform->started_at->toFormattedDateString()]) }}</p>
                    @endif
                </div>
            </section>

            @if ($platform->about)
                <section class="pt-4 pb-8 xl:safe-area-inset">
                    <x-section-nav class="pt-4">
                        <x-slot:title>
                            {{ __('About') }}
                        </x-slot:title>
                    </x-section-nav>

                    <x-truncated-text class="max-w-7xl ml-4 mr-4">
                        <x-slot:text>
                            {!! nl2br(e($platform->about)) !!}
                        </x-slot:text>
                    </x-truncated-text>
                </section>
            @endif

            <section class="pb-8 xl:safe-area-inset">
                <x-section-nav class="pt-4">
                    <x-slot:title>
                        {{ __('Information') }}
                    </x-slot:title>
                </x-section-nav>

                <div class="grid gap-4 pl-4 pr-4 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4">
                    <x-information-list id="released_on" title="{{ __('Released On') }}" icon="{{ asset('images/symbols/calendar.svg') }}">
                        <x-slot:information>
                            {{ $platform->started_at?->toFormattedDateString() ?? '-' }}
                        </x-slot:information>

                        <x-slot:footer>
                            @if (!empty($platform->started_at))
                                {{ __('The platform was released :x years ago.', ['x' => $platform->started_at?->age]) }}
                            @endif
                        </x-slot:footer>
                    </x-information-list>

                    <x-information-list id="generation" title="{{ __('Generation') }}" icon="{{ asset('images/symbols/building_2.svg') }}">
                        <x-slot:information>
                            @if (empty($platform->generation))
                                -
                            @else
                                {{ __(':x Generation', ['x' => ordinal_number($platform->generation)]) }}
                            @endif
                        </x-slot:information>
                    </x-information-list>

                    <x-information-list id="type" title="{{ __('Type') }}" icon="{{ asset('images/symbols/safari.svg') }}">
                        <x-slot:information>
                            {{ $platform->type?->description ?? '-' }}
                        </x-slot:information>
                    </x-information-list>
                </div>
            </section>

            <x-platform.media-section :platform="$platform" :type="\App\Models\Game::class" />
        </div>
    </main>
</x-base-layout>
