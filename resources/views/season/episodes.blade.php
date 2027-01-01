<x-base-layout>
    <x-slot:title>
        {{ __(':x Episodes', ['x' => $season->title]) }} | {!! $anime->title !!}
    </x-slot:title>

    <x-slot:description>
        {{ $season->synopsis ?? __('Discover the extensive list of :x episodes only on :y, the largest, free online anime, manga, game & music database in the world.', ['x' => $anime->title, 'y' => config('app.name')]) }}
    </x-slot:description>

    <x-slot:meta>
        <meta property="og:title" content="{{ __(':x Episodes', ['x' => $season->title]) }} | {{ $anime->title }} — {{ config('app.name') }}" />
        <meta property="og:description" content="{{ $season->synopsis ?? __('Discover the extensive list of :x episodes on :y, the largest, free online anime, manga, game & music database in the world.', ['x' => $anime->title, 'y' => config('app.name')]) }}" />
        <meta property="og:image" content="{{ $season->getFirstMediaFullUrl(\App\Enums\MediaCollection::Poster()) ?? asset('images/placeholders/anime_poster.webp') }}" />
        <meta property="og:type" content="video.tv_show" />
        <meta property="video:duration" content="{{ $season->duration }}" />
        <meta property="video:release_date" content="{{ $season->started_at?->toIso8601String() }}" />
        <link rel="canonical" href="{{ canonical_url(route('seasons.episodes', $season)) }}">
    </x-slot:meta>

    <x-slot:appArgument>
        seasons/{{ $season->id }}/episodes
    </x-slot:appArgument>

    <main>
        <div class="pb-6" data-paginated="episodes" data-paginated-refresh-on="update-season">
            <x-back-link
                :url="route('anime.seasons', $anime)"
                :label="__(':x Seasons', ['x' => $anime->title])"
                :title="__(':x Episodes', ['x' => $season->title])"
            >
                <x-slot:actions>
                    <x-season-watch-button :season="$season" />

                    <x-circle-button :title="__('Share')" data-share-item="{{ \App\Enums\ShareCardKind::Season }}.{{ $season->public_id }}">
                        @svg('square_and_arrow_up_fill', 'fill-current', ['width' => '44'])
                    </x-circle-button>

                    @if ($canUpdateEpisodes && app()->isLocal())
                        <x-circle-button x-data x-on:click="window.Livewire.dispatch('episodes-update', { id: {{ $season->id }} })">
                            @svg('arrow_clockwise', 'fill-current', ['width' => '44'])
                        </x-circle-button>
                    @endif

                    @can('contribute')
                        <x-circle-link href="{{ route('seasons.edit', $season) }}" rel="nofollow" :title="__('Edit')" wire:navigate>
                            @svg('pencil', 'fill-current', ['width' => '44'])
                        </x-circle-link>
                    @endcan

                    @can('edit-catalog')
                        <x-circle-link href="{{ route('seasons.history', $season) }}" rel="nofollow" :title="__('History')" wire:navigate>
                            @svg('list_bullet_rectangle', 'fill-current', ['width' => '44'])
                        </x-circle-link>
                    @endcan
                </x-slot:actions>

                <x-search-bar :criteria="$criteria" :action="route('seasons.episodes', $season)">
                    <x-slot:rightBarButtonItems>
                        <x-square-link href="{{ route('seasons.episodes.random', $season) }}" wire:navigate>
                            @svg('dice', 'fill-current', ['aria-labelledby' => 'random episode', 'width' => '28'])
                        </x-square-link>
                    </x-slot:rightBarButtonItems>
                </x-search-bar>
            </x-back-link>

            <livewire:components.season-episodes :season="$season" :query="$query" :character-slug="$characterSlug" />

            @auth
                <div
                    x-data="confirmModal({ modal: 'season-unwatch', event: 'season-watch' })"
                    x-on:season-unwatch-modal.window="open($event.detail)"
                    x-on:season-watched.window="settle()"
                    x-on:user-actions-failed.window="busy = false"
                >
                    <x-dialog-modal id="season-unwatch" maxWidth="md">
                        <x-slot:title>
                            {{ __('Mark All as Unwatched?') }}
                        </x-slot:title>

                        <x-slot:content>
                            <p class="pl-4 pr-4 pt-4 pb-4 text-sm">{{ __('This removes every viewing of this season’s episodes, including their dates.') }}</p>
                        </x-slot:content>

                        <x-slot:footer>
                            <x-button type="button" variant="secondary" x-on:click="close()" x-bind:disabled="busy">{{ __('Cancel') }}</x-button>
                            <x-danger-button class="ml-2" x-on:click="confirm()" x-bind:disabled="busy">{{ __('Mark All as Unwatched') }}</x-danger-button>
                        </x-slot:footer>
                    </x-dialog-modal>
                </div>
            @endauth
        </div>
    </main>
</x-base-layout>
