<x-base-layout>
    <x-slot:title>
        {!! $pageTitle !!}
    </x-slot:title>

    <x-slot:description>
        {{ $metaDescription }}
    </x-slot:description>

    <x-slot:meta>
        <meta property="og:title" content="{{ $pageTitle }} — {{ config('app.name') }}" />
        <meta property="og:description" content="{{ $metaDescription }}" />
        <meta property="og:image" content="{{ $episode->getFirstMediaFullUrl(\App\Enums\MediaCollection::Banner()) ?? $season->getFirstMediaFullUrl(\App\Enums\MediaCollection::Poster()) ?? asset('images/placeholders/episode_banner.webp') }}" />
        <meta property="og:type" content="video.episode" />
        <meta property="video:series" content="{{ $anime->title }}" />
        @if ($videos->isNotEmpty() || $fallbackVideo !== null)
            <meta property="og:video:type" content="text/html">
            <meta property="og:video:url" content="{{ route('embed.episodes', $episode) }}">
            <meta property="og:video:height" content="1080">
            <meta property="og:video:width" content="1920">
        @endif
        <meta property="video:duration" content="{{ $episode->duration }}" />
        <meta property="video:release_date" content="{{ $episode->started_at?->toIso8601String() }}" />
        <meta property="twitter:title" content="{{ $pageTitle }} — {{ config('app.name') }}" />
        <meta property="twitter:description" content="{{ $metaDescription }}" />
        <meta property="twitter:card" content="summary_large_image" />
        <meta property="twitter:image" content="{{ $episode->getFirstMediaFullUrl(\App\Enums\MediaCollection::Banner()) ?? $season->getFirstMediaFullUrl(\App\Enums\MediaCollection::Poster()) ?? asset('images/promotional/social_preview_icon_only.webp') }}" />
        <meta property="twitter:image:alt" content="{{ $episode->synopsis }}" />
        @if ($episode->is_nsfw)
            <meta name="rating" content="adult" />
        @endif
        <link rel="canonical" href="{{ route('episodes.details', $episode) }}">
        <x-misc.schema :data="$schema" />

        <link rel="alternate" type="application/json+oembed" href="{{ route('oembed', ['format' => 'json', 'url' => route('episodes.details', $episode)]) }}">
        <link rel="alternate" type="application/json+oembed" href="{{ route('oembed', ['format' => 'xml', 'url' => route('episodes.details', $episode)]) }}">
    </x-slot:meta>

    <x-slot:styles>
        @vite(['resources/css/watch.css', 'resources/css/episode.css'])
    </x-slot:styles>

    <x-slot:appArgument>
        episodes/{{ $episode->id }}
    </x-slot:appArgument>

    <x-slot:scripts>
        @vite(['resources/js/emoji.js', 'resources/js/episode.js', 'resources/js/watch.js'])
    </x-slot:scripts>

    @php($hasVideo = $videos->isNotEmpty() || $fallbackVideo !== null)

    <main x-data>
        <div
            x-data="{
                preferredVideoSource: $persist('Default'),
                isCompact: $persist(false).as('_x_compactComments'),
                showsTime: $persist(true).as('_x_showCommentTime'),
                sources: {{ Js::from($videos->keys()->all()) }}
            }"
            x-init="if (!sources.includes(preferredVideoSource) && {{ Js::from($defaultSource) }} !== null) preferredVideoSource = {{ Js::from($defaultSource) }}"
            data-watch
            data-chat
            data-danmaku
            data-time
            x-bind:data-compact="isCompact"
            x-bind:data-time="showsTime"
            data-has-controls
            @if ($hasVideo) data-plays-video @endif
        >
            {{-- Theater mode applies before the first paint --}}
            <script>
                (function (page) {
                    try {
                        page.toggleAttribute('data-theater', page.hasAttribute('data-plays-video') && localStorage.getItem('_x_theaterMode') === 'true')
                        page.toggleAttribute('data-chat', localStorage.getItem('_x_showChat') !== 'false')
                    } catch (error) {
                    }
                })(document.currentScript.parentElement)
            </script>

            <x-episode.stage :episode="$episode" :videos="$videos" :fallback-video="$fallbackVideo" :activity="$commentActivity" :timestamp="$timestamp" />

            <div data-watch-details>
                <div class="flex flex-col gap-6 pt-4 min-w-0">
                    {{-- Bio lockup --}}
                    <section class="xl:safe-area-inset" data-episode-lockup>
                        <div class="flex flex-col justify-between gap-4 pl-4 pr-4 lg:flex-row">
                            <div class="flex gap-3 min-w-0">
                                <a class="shrink-0" href="{{ route('anime.details', $anime) }}" wire:navigate data-watch-poster>
                                    <x-lockups.media-poster :model="$season->getFirstMedia(\App\Enums\MediaCollection::Poster) === null ? $anime : $season" :kind="\App\Enums\UserLibraryKind::Anime" />
                                </a>

                                <div class="min-w-0">
                                    <h1 class="font-semibold text-lg leading-tight">{{ $episode->title }}</h1>

                                    <p class="mt-1 text-sm text-secondary">{{ collect([$episode->view_count ? __(':x views', ['x' => number_format($episode->view_count)]) : null, $episode->started_at?->toFormattedDateString(), $episode->duration_string])->filter()->join(' · ') }}</p>
                                </div>
                            </div>

                            <div class="flex items-center justify-between gap-2 shrink-0 h-8">
                                <div
                                    class="flex flex-nowrap items-center gap-2"
                                    x-data="titleActions({{ Js::from(['type' => $anime->getMorphClass(), 'id' => $anime->id, 'slug' => $anime->slug, 'kind' => \App\Enums\UserLibraryKind::fromTitle($anime), 'tracking' => $isTracking, 'favorited' => false, 'reminded' => $isReminded]) }})"
                                    x-on:kurozora:library-changed.window="readSynced($event.detail)"
                                    x-on:library-updated.window="syncLibrary($event.detail)"
                                    x-on:title-reminded.window="syncReminder($event.detail)"
                                    x-on:user-actions-failed.window="busy = false"
                                >
                                    {{-- Watch --}}
                                    <x-episode-watch-button :episode="$episode" />

                                    {{-- Reminders --}}
                                    <x-circle-button
                                        x-on:click="remind()"
                                        x-bind:disabled="busy"
                                        x-show="tracking"
                                        :style="$isTracking ? null : 'display: none;'"
                                    >
                                        @svg('bell_fill', 'fill-current', ['width' => '44', 'x-show' => 'reminded'] + ($isReminded ? [] : ['style' => 'display: none;']))
                                        @svg('bell', 'fill-current', ['width' => '44', 'x-show' => '!reminded'] + ($isReminded ? ['style' => 'display: none;'] : []))
                                    </x-circle-button>
                                </div>

                                <div class="flex flex-nowrap items-center gap-2">
                                    {{-- Theater mode of a video with its own controls --}}
                                    @if ($videos->isNotEmpty())
                                        <div class="hidden gap-2 lg:flex" data-watch-frame-controls>
                                            <x-circle-button type="button" :title="__('Comments')" :aria-label="__('Comments')" data-watch-toggle="chat">
                                                @svg('bubble_left_and_bubble_right_fill', 'fill-current', ['width' => '28'])
                                            </x-circle-button>

                                            <x-circle-button type="button" :title="__('Theater Mode')" :aria-label="__('Theater Mode')" data-watch-toggle="theater">
                                                @svg('rectangle_fill', 'fill-current', ['width' => '28', 'data-watch-icon' => 'off'])
                                                @svg('rectangle_inset_topleft_filled', 'fill-current', ['width' => '28', 'data-watch-icon' => 'on'])
                                            </x-circle-button>
                                        </div>
                                    @endif

                                    {{-- Video Source --}}
                                    @if ($videos->count() > 1)
                                        <x-episode.video-sources :model="$episode" />
                                    @endif

                                    {{-- Edit --}}
                                    @can('contribute')
                                        <x-circle-link href="{{ route('episodes.edit', $episode) }}" rel="nofollow" :title="__('Edit')" wire:navigate>
                                            @svg('pencil', 'fill-current', ['width' => '44'])
                                        </x-circle-link>
                                    @endcan

                                    @can('edit-catalog')
                                        <x-circle-link href="{{ route('episodes.history', $episode) }}" rel="nofollow" :title="__('History')" wire:navigate>
                                            @svg('list_bullet_rectangle', 'fill-current', ['width' => '44'])
                                        </x-circle-link>
                                    @endcan

                                    {{-- More Options --}}
                                    <x-catalog-more-button :model="$episode" :color="null" is-inline />
                                </div>
                            </div>
                        </div>
                    </section>

                    <section id="badges" class="flex flex-row flex-nowrap whitespace-nowrap justify-between items-center text-center pt-4 pb-5 pl-4 pr-4 overflow-x-scroll no-scrollbar xl:safe-area-inset-scroll">
                        <div id="ratingBadge" class="grow pr-12">
                            <a class="flex flex-col items-center no-external-icon" href="#ratingsAndReviews">
                                <p class="font-bold text-tint">
                                    {{ number_format($episode->mediaStat->rating_average, 1) }}
                                </p>

                                <x-star-rating-display :rating="$episode->mediaStat->rating_average" star-size="sm" />

                                <p class="text-sm text-secondary">{{ trans_choice('[0,1] Not enough ratings|[2,*] :x reviews', (int) $episode?->mediaStat?->rating_count, ['x' => number_shorten((int) $episode?->mediaStat?->rating_count, 0, true)]) }}</p>
                            </a>
                        </div>

                        <div id="seasonBadge" class="grow px-12 border-l border-primary">
                            <a class="flex flex-col items-center" href="{{ route('anime.seasons', $anime) }}" wire:navigate>
                                <p class="font-bold">{{ __('#:x', ['x' => $season->number]) }}</p>
                                <p class="text-tint">
                                    @svg('tv_fill', 'fill-current', ['width' => '20'])
                                </p>
                                <p class="text-sm text-secondary">{{ __('Season') }}</p>
                            </a>
                        </div>

                        <div id="rankingBadge" class="grow px-12 border-l border-primary">
                            <a class="flex flex-col items-center" href="{{ route('charts.top', App\Enums\ChartKind::Episodes) }}" wire:navigate>
                                <p class="font-bold">{{ trans_choice('{0} -|[1,*] #:x', $episode?->mediaStat?->rank_total ?? 0, ['x' => $episode?->mediaStat?->rank_total ?? 0]) }}</p>
                                <p class="text-tint">
                                    @svg('chart_bar_fill', 'fill-current', ['width' => '20'])
                                </p>
                                <p class="text-sm text-secondary">{{ __('Chart') }}</p>
                            </a>
                        </div>

                        @if ($previousEpisode)
                            <div id="previousEpisodeBadge" class="grow px-12 border-l border-primary">
                                <a class="flex flex-col items-center" href="{{ route('episodes.details', $previousEpisode) }}" wire:navigate>
                                    <p class="font-bold">{{ __('Episode :x', ['x' => $previousEpisode->number_total]) }}</p>
                                    <p class="text-tint">
                                        @svg('arrowshape_turn_up_backward_tv_fill', 'fill-current', ['width' => '20'])
                                    </p>
                                    <p class="text-sm text-secondary">{{ __('Previous') }}</p>
                                </a>
                            </div>
                        @endif

                        @if ($nextEpisode)
                            <div id="nextEpisodeBadge" class="grow px-12 border-l border-primary">
                                <a class="flex flex-col items-center" href="{{ route('episodes.details', $nextEpisode) }}" wire:navigate>
                                    <p class="font-bold">{{ __('Episode :x', ['x' => $nextEpisode->number_total]) }}</p>
                                    <p class="text-tint">
                                        @svg('arrowshape_turn_up_forward_tv_fill', 'fill-current', ['width' => '20'])
                                    </p>
                                    <p class="text-sm text-secondary">{{ __('Next') }}</p>
                                </a>
                            </div>
                        @endif

                        <div id="animeBadge" class="grow px-12 border-l border-primary">
                            <a class="flex flex-col items-center" href="{{ route('anime.details', $anime) }}" wire:navigate>
                                <p class="font-bold line-clamp-1">{{ substr($anime->title, 0, 25) }}</p>
                                <p class="text-tint">
                                    @svg('tv_fill', 'fill-current', ['width' => '20'])
                                </p>
                                <p class="text-sm text-secondary">{{ __('Anime') }}</p>
                            </a>
                        </div>
                    </section>

                    @if (!empty($episode->synopsis))
                        <section class="pb-8 xl:safe-area-inset">
                            <x-section-nav class="flex flex-nowrap justify-between mb-5 pt-4">
                                <x-slot:title>
                                    {{ __('Synopsis') }}
                                </x-slot:title>
                            </x-section-nav>

                            <x-truncated-text class="max-w-7xl ml-4 mr-4">
                                <x-slot:text>
                                    {!! nl2br(e($episode->synopsis)) !!}
                                </x-slot:text>
                            </x-truncated-text>
                        </section>
                    @endif

                    <section id="ratingsAndReviews" class="pb-8 xl:safe-area-inset">
                        <x-section-nav class="pt-4">
                            <x-slot:title>
                                {{ __('Ratings & Reviews') }}
                            </x-slot:title>

                            <x-slot:action>
                                <x-section-nav-link href="{{ route('episodes.reviews', $episode) }}">{{ __('See All') }}</x-section-nav-link>
                            </x-slot:action>
                        </x-section-nav>

                        <div class="flex flex-row flex-wrap justify-between gap-4 pl-4 pr-4">
                            <div class="flex flex-col justify-end text-center">
                                <p class="font-bold text-6xl">{{ number_format($episode->mediaStat->rating_average, 1) }}</p>
                                <p class="font-bold text-sm text-secondary">{{ __('out of 5') }}</p>
                            </div>

                            <div class="flex flex-col justify-end items-center text-center">
                                @svg('star_fill', 'fill-current', ['width' => 32])
                                <p class="font-bold text-2xl">{{ number_format($episode->mediaStat->positivePercentage) }}%</p>
                                <p class="text-sm text-secondary">{{ $episode->mediaStat->sentiment }}</p>
                            </div>

                            <div class="flex flex-col w-full justify-end text-right sm:w-auto">
                                <x-star-rating-bar :media-stat="$episode->mediaStat" />

                                <p class="text-sm text-secondary">{{ trans_choice('[0,1] Not enough ratings|[2,*] :x Ratings', $episode?->mediaStat?->rating_count ?? 0, ['x' => number_format($episode?->mediaStat?->rating_count ?? 0)]) }}</p>
                            </div>
                        </div>
                    </section>

                    <section id="writeAReview" class="pb-8">
                        <div class="xl:safe-area-inset">
                            <x-hr class="ml-4 mr-4 pb-5" />
                        </div>

                        <div class="flex flex-row flex-wrap gap-4 pl-4 pr-4 xl:safe-area-inset-scroll">
                            <div class="flex justify-between items-center">
                                <p class="">{{ __('Click to Rate:') }}</p>

                                <livewire:components.rating-input :model-id="$episode->id" :model-type="$episode->getMorphClass()" :rating="$userRating->first()?->rating" :star-size="'md'" :review-box-id="$reviewBoxID" :rating-restriction="$ratingRestriction" :has-review="filled($userRating->first()?->description)" />
                            </div>

                            <div class="flex justify-between">
                                <x-simple-button class="gap-1" x-on:click="Livewire.dispatch('show-review-box', { id: {{ Js::from($reviewBoxID) }} })">
                                    @svg('pencil', 'fill-current', ['width' => 18])
                                    {{ __('Write a Review') }}
                                </x-simple-button>
                            </div>

                            <div></div>
                        </div>

                        <div class="mt-5">
                            <x-sections.reviews :model="$episode" :review-box-id="$reviewBoxID" />
                        </div>
                    </section>

                    <section class="pb-8 xl:safe-area-inset">
                        <x-section-nav class="pt-4">
                            <x-slot:title>
                                {{ __('Information') }}
                            </x-slot:title>
                        </x-section-nav>

                        <div class="grid gap-4 pl-4 pr-4 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4">
                            <x-information-list id="number" title="{{ __('Number') }}" icon="{{ asset('images/symbols/number.svg') }}">
                                <x-slot:information>
                                    {{ $episode->number_total }}
                                </x-slot:information>

                                <x-slot:footer>
                                    <p class="text-sm">{{ __('#:x in the current season.', ['x' => $episode->number]) }}</p>
                                </x-slot:footer>
                            </x-information-list>

                            <x-information-list id="duration" title="{{ __('Duration') }}" icon="{{ asset('images/symbols/hourglass.svg') }}">
                                <x-slot:information>
                                    {{ $episode->duration_string ?: '-' }}
                                </x-slot:information>
                            </x-information-list>

                            <x-information-list id="aired" title="{{ __('Aired') }}" icon="{{ asset('images/symbols/calendar.svg') }}">
                                @if (!empty($episode->started_at))
                                    <x-slot:information>
                                        🚀 {{ $episode->started_at->toFormattedDateString() }}
                                    </x-slot:information>

                                    <x-slot:footer>
                                        @if ($episode->started_at->isFuture())
                                            {{ __('The episode will air on the announced date.') }}
                                        @else
                                            {{ __('The episode has finished airing.') }}
                                        @endif
                                    </x-slot:footer>
                                @else
                                    <x-slot:information>
                                        -
                                    </x-slot:information>
                                    <x-slot:footer>
                                        {{ __('Airing date is unknown.') }}
                                    </x-slot:footer>
                                @endif
                            </x-information-list>
                        </div>
                    </section>

                    <x-cast-section :kind="\App\Enums\UserLibraryKind::Anime" :model="$episode" />

                    <x-staff-section :kind="\App\Enums\UserLibraryKind::Anime" :model="$episode" />
                </div>

                <div class="flex flex-col gap-4 pt-4 pb-4 min-w-0" data-watch-side>
                    @if ($nextEpisode)
                        <x-episode.up-next :next-episode="$nextEpisode" />
                    @endif

                    <x-episode.suggested-episodes :episode="$episode" :refresh-url="$suggestedRefreshUrl" />
                </div>
            </div>
        </div>

        <x-reviews.report-modal />
        <x-episode.comment-modals />

        <livewire:components.review-box :review-box-id="$reviewBoxID" :model-id="$episode->id" :model-type="$episode->getMorphClass()" :user-rating="$userRating->first()" :rating-restriction="$ratingRestriction" />
    </main>
</x-base-layout>
