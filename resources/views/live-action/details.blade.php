<x-base-layout>
    <x-slot:title>
        {!! $liveAction->title !!}
    </x-slot:title>

    <x-slot:description>
        {{ $metaDescription }}
    </x-slot:description>

    <x-slot:meta>
        <meta property="og:title" content="{{ $liveAction->title }} — {{ config('app.name') }}" />
        <meta property="og:description" content="{{ $metaDescription }}" />
        <meta property="og:image" content="{{ $liveAction->getFirstMediaFullUrl(\App\Enums\MediaCollection::Banner()) ?? $liveAction->getFirstMediaFullUrl(\App\Enums\MediaCollection::Poster()) ?? asset('images/promotional/social_preview_icon_only.webp') }}" />
        @if (filled($liveAction->video_url))
            <meta property="og:video" content="{{ $liveAction->video_url }}" />
        @endif
        <meta property="og:type" content="video.tv_show" />
        <meta property="video:duration" content="{{ $liveAction->duration }}" />
        <meta property="video:release_date" content="{{ $liveAction->started_at?->toIso8601String() }}" />
        @foreach ($liveAction->tags() as $tag)
            <meta property="video:tag" content="{{ $tag->name }}" />
        @endforeach
        <meta property="twitter:title" content="{{ $liveAction->title }} — {{ config('app.name') }}" />
        <meta property="twitter:description" content="{{ $metaDescription }}" />
        <meta property="twitter:card" content="summary_large_image" />
        <meta property="twitter:image" content="{{ $liveAction->getFirstMediaFullUrl(\App\Enums\MediaCollection::Banner()) ?? $liveAction->getFirstMediaFullUrl(\App\Enums\MediaCollection::Poster()) ?? asset('images/promotional/social_preview_icon_only.webp') }}" />
        <meta property="twitter:image:alt" content="{{ $liveAction->synopsis }}" />
        @if ($liveAction->is_nsfw)
            <meta name="rating" content="adult" />
        @endif
        <link rel="canonical" href="{{ route('live-action.details', $liveAction) }}">
        <x-misc.schema :data="$schema" />
    </x-slot:meta>

    <x-slot:appArgument>
        live-action/{{ $liveAction->id }}
    </x-slot:appArgument>

    @php
        $bannerMedia = $liveAction->getFirstMedia(\App\Enums\MediaCollection::Banner) ?? $liveAction->getFirstMedia(\App\Enums\MediaCollection::Poster);
        $bannerSrcset = $bannerMedia?->srcset();
        $posterSrcset = $liveAction->getFirstMedia(\App\Enums\MediaCollection::Poster)?->srcset();
    @endphp

    <main x-data>
        <div class="pb-6">
            <div class="relative overflow-hidden" style="max-height: 80vh;">
                <div class="relative flex flex-nowrap md:h-full xl:safe-area-inset">
                    <x-picture
                        class="w-full aspect-video overflow-hidden"
                        style="max-height: 80vh; {{ $bannerMedia?->cssColorDeclarations('background-color', 'background_color') ?? 'background-color: var(--bg-secondary-color);' }}"
                    >
                        <img class="w-full h-full object-cover lazyload" data-sizes="auto" data-src="{{ $bannerUrl }}" @if ($bannerSrcset) data-srcset="{{ $bannerSrcset }}" @endif alt="{{ $liveAction->title }} Banner" title="{{ $liveAction->title }}">
                    </x-picture>

                    <x-background-extension :source="$bannerUrl" :srcset="$bannerSrcset" />

                    @if (!empty($liveAction->video_url))
                        <div class="absolute top-0 bottom-0 left-0 right-0 xl:safe-area-inset">
                            <div class="flex flex-col justify-center items-center h-full md:pb-40 lg:pb-0">
                                <button
                                    class="inline-flex items-center pt-4 pr-4 pb-4 pl-4 bg-blur backdrop-blur-sm border border-transparent rounded-full font-semibold text-xs uppercase tracking-widest shadow-md hover:bg-tint-800 hover:btn-text-tinted active:bg-tint active:btn-text-tinted focus:outline-hidden disabled:bg-gray-100 disabled:text-gray-300 disabled:cursor-default disabled:opacity-100 transition ease-in-out duration-150"
                                    x-on:click="$dispatch('open-modal', { id: 'trailer-video' })"
                                >
                                    @svg('play_fill', 'fill-current', ['width' => '34'])
                                </button>
                            </div>
                        </div>
                    @endif
                </div>

                <x-catalog-more-button :model="$liveAction" />

                <div class="md:absolute md:bottom-0 md:left-0 md:right-0 lg:pl-4 lg:pr-4 xl:safe-area-inset">
                    <div class="relative flex flex-nowrap pt-4 pb-8 pl-4 pr-4 md:mx-auto md:mb-8 md:p-2 md:max-w-lg md:bg-blur md:backdrop-filter md:backdrop-blur-sm md:rounded-lg">
                        <div class="absolute top-0 right-0 left-0 h-full rounded-lg md:bg-blur md:backdrop-filter md:backdrop-blur-sm"></div>

                        <x-film-cover
                            class="w-28 h-40 mr-2"
                            :fill-style="$liveAction->getFirstMedia(\App\Enums\MediaCollection::Poster)?->cssColorDeclarations('fill', 'background_color') ?? 'fill: var(--bg-secondary-color);'"
                        >
                            <img class="w-full h-full object-cover lazyload" data-sizes="auto" data-src="{{ $liveAction->getFirstMediaFullUrl(\App\Enums\MediaCollection::Poster()) ?? asset('images/placeholders/anime_poster.webp') }}" @if ($posterSrcset) data-srcset="{{ $posterSrcset }}" @endif alt="{{ $liveAction->title }} Poster" title="{{ $liveAction->title }}">
                        </x-film-cover>

                        <div class="relative flex flex-col gap-2 justify-between w-full">
                            <div>
                                <p class="font-semibold text-lg leading-tight break-all">{{ $liveAction->title }}</p>

                                <p class="text-sm leading-tight">{{ $liveAction->information_summary }}</p>

                                <div class="flex w-full justify-between mt-2 gap-1 sm:gap-4">
                                    <p class="grow pt-1 pr-1 pb-1 pl-1 text-white text-center text-xs font-semibold whitespace-nowrap rounded-md" style="background-color: {{ $liveAction->status->color }};">{{ $liveAction->status->name }}</p>

                                    <p class="grow pt-1 pr-1 pb-1 pl-1 bg-white text-black text-center text-xs font-semibold whitespace-nowrap rounded-md"> {{ trans_choice('{0} Rank -|[1,*] Rank #:x', $liveAction->mediaStat?->rank_total ?? 0, ['x' => $liveAction->mediaStat?->rank_total ?? 0]) }}</p>
                                </div>
                            </div>

                            <div class="flex flex-wrap gap-1 justify-between">
                                <div class="flex gap-2">
                                    <x-library-button :model="$liveAction" />

                                    @can('contribute')
                                        <x-circle-link href="{{ route('live-action.edit', $liveAction) }}" rel="nofollow" :title="__('Edit')" wire:navigate>
                                            @svg('pencil', 'fill-current', ['width' => '44'])
                                        </x-circle-link>
                                    @endcan

                                    @can('edit-catalog')
                                        <x-circle-link href="{{ route('live-action.history', $liveAction) }}" rel="nofollow" :title="__('History')" wire:navigate>
                                            @svg('list_bullet_rectangle', 'fill-current', ['width' => '44'])
                                        </x-circle-link>
                                    @endcan
                                </div>

                                <div
                                    class="flex gap-2"
                                    x-data="titleActions({{ Js::from(['type' => $liveAction->getMorphClass(), 'id' => $liveAction->id, 'tracking' => $isTracking, 'favorited' => $isFavorited, 'reminded' => $isReminded]) }})"
                                    x-on:library-updated.window="syncLibrary($event.detail)"
                                    x-on:title-favorited.window="syncFavorite($event.detail)"
                                    x-on:title-reminded.window="syncReminder($event.detail)"
                                    x-on:user-actions-failed.window="busy = false"
                                >
                                    <x-circle-button
                                        x-on:click="remind()"
                                        x-bind:disabled="busy"
                                        x-show="tracking"
                                        :style="$isTracking ? null : 'display: none;'"
                                    >
                                        @svg('bell_fill', 'fill-current', ['width' => '44', 'x-show' => 'reminded'] + ($isReminded ? [] : ['style' => 'display: none;']))
                                        @svg('bell', 'fill-current', ['width' => '44', 'x-show' => '!reminded'] + ($isReminded ? ['style' => 'display: none;'] : []))
                                    </x-circle-button>

                                    <x-circle-button
                                        x-on:click="favorite()"
                                        x-bind:disabled="busy"
                                        x-show="tracking"
                                        :style="$isTracking ? null : 'display: none;'"
                                    >
                                        @svg('heart_fill', 'fill-current', ['width' => '44', 'x-show' => 'favorited'] + ($isFavorited ? [] : ['style' => 'display: none;']))
                                        @svg('heart', 'fill-current', ['width' => '44', 'x-show' => '!favorited'] + ($isFavorited ? ['style' => 'display: none;'] : []))
                                    </x-circle-button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div>
                <section id="badges" class="flex flex-row flex-nowrap whitespace-nowrap justify-between items-center text-center pt-4 pb-5 pl-4 pr-4 overflow-x-scroll no-scrollbar xl:safe-area-inset-scroll">
                    <div id="ratingBadge" class="grow pr-12">
                        <a class="flex flex-col items-center no-external-icon" href="#ratingsAndReviews">
                            <p class="font-bold text-tint">
                                {{ number_format($liveAction->mediaStat->rating_average, 1) }}
                            </p>

                            <x-star-rating-display :rating="$liveAction->mediaStat->rating_average" star-size="sm" />

                            <p class="text-sm text-secondary">{{ trans_choice('[0,1] Not enough ratings|[2,*] :x reviews', (int) $liveAction->mediaStat?->rating_count, ['x' => number_shorten((int) $liveAction->mediaStat?->rating_count, 0, true)]) }}</p>
                        </a>
                    </div>

                    @if ($liveAction->started_at && $liveAction->air_season)
                        <div id="seasonBadge" class="grow pr-12 border-l border-primary" style="padding-left: 3rem;">
                            <a class="flex flex-col items-center" href="{{ route('live-action.seasons.year.season', [$liveAction->started_at->year, $liveAction->air_season->key]) }}" wire:navigate>
                                <p class="font-bold">{{ $liveAction->air_season->description }}</p>
                                <p class="text-tint">
                                    {{ $liveAction->air_season->symbol() }}
                                </p>
                                <p class="text-sm text-secondary">{{ $liveAction->started_at->year }}</p>
                            </a>
                        </div>
                    @endif

                    <div id="rankingBadge" class="grow pr-12 border-l border-primary" style="padding-left: 3rem;">
                        <a class="flex flex-col items-center" href="{{ route('charts.top', App\Enums\ChartKind::LiveAction) }}" wire:navigate>
                            <p class="font-bold">{{ trans_choice('{0} -|[1,*] #:x', $liveAction->mediaStat?->rank_total ?? 0, ['x' => $liveAction->mediaStat?->rank_total ?? 0]) }}</p>
                            <p class="text-tint">
                                @svg('chart_bar_fill', 'fill-current', ['width' => '20'])
                            </p>
                            <p class="text-sm text-secondary">{{ __('Chart') }}</p>
                        </a>
                    </div>

                    <div id="tvRatingBadge" class="grow pr-12 border-l border-primary" style="padding-left: 3rem;">
                        <a class="flex flex-col items-center" href="{{ route('live-action.parentalguide', $liveAction) }}" wire:navigate>
                            <p class="font-bold">{{ $liveAction->tvRating->name }}</p>
                            <p class="text-tint">
                                @svg('tv_fill', 'fill-current', ['width' => '20'])
                            </p>
                            <p class="text-sm text-secondary">{{ __('Rated') }}</p>
                        </a>
                    </div>

                    @if (!empty($studio))
                        <div id="studioBadge" class="grow pr-12 border-l border-primary" style="padding-left: 3rem;">
                            <a class="flex flex-col items-center" href="{{ route('studios.details', $studio) }}" wire:navigate>
                                <p class="font-bold">{{ $studio->name }}</p>
                                <p class="text-tint">
                                    @svg('building_2_fill', 'fill-current', ['width' => '20'])
                                </p>
                                <p class="text-sm text-secondary">{{ __('Studio') }}</p>
                            </a>
                        </div>
                    @endif

                    @if (!empty($liveAction->countryOfOrigin))
                        <div id="countryBadge" class="grow pr-12 border-l border-primary" style="padding-left: 3rem;">
                            <a class="flex flex-col items-center no-external-icon" href="#country">
                                <p class="font-bold">{{ strtoupper($liveAction->countryOfOrigin->value) }}</p>
                                <p class="text-tint">
                                    @svg('globe', 'fill-current', ['width' => '20'])
                                </p>
                                <p class="text-sm text-secondary">{{ __('Country') }}</p>
                            </a>
                        </div>
                    @endif

                    @if ($primaryLanguage = $liveAction->primaryLanguage())
                        <div id="languageBadge" class="grow pr-12 border-l border-primary" style="padding-left: 3rem;">
                            <a class="flex flex-col items-center no-external-icon" href="#languages">
                                <p class="font-bold">{{ strtoupper($primaryLanguage->code) }}</p>
                                <p class="text-tint">
                                    @svg('character_bubble_fill', 'fill-current', ['width' => '20'])
                                </p>
                                <p class="text-sm text-secondary">{{ trans_choice('{0} Language|{1} +:x More Language|[2,*] +:x More Languages', $liveAction->supported_languages_count - 1, ['x' => $liveAction->supported_languages_count - 1]) }}</p>
                            </a>
                        </div>
                    @endif
                </section>

                @if ($hasUpcomingBroadcast && !empty($liveAction->air_time))
                    <section id="countdown" class="pb-8 xl:safe-area-inset">
                        <x-countdown-bar
                            class="ml-4 mr-4"
                            :caption="__('Next Episode')"
                            :schedule="$liveAction->broadcast_string"
                            :timestamp="$liveAction->broadcast_date->timestamp"
                            anchor="#broadcast"
                        />
                    </section>
                @endif

                @if (!empty($liveAction->synopsis))
                    <section class="pb-8 xl:safe-area-inset">
                        <x-section-nav class="flex flex-nowrap justify-between mb-5 pt-4">
                            <x-slot:title>
                                {{ __('Synopsis') }}
                            </x-slot:title>
                        </x-section-nav>

                        <x-truncated-text class="max-w-7xl ml-4 mr-4">
                            <x-slot:text>
                                {!! nl2br(e($liveAction->synopsis)) !!}
                            </x-slot:text>
                        </x-truncated-text>
                    </section>
                @endif

                <x-watch-section :model="$liveAction" />

                <section id="ratingsAndReviews" class="pb-8 xl:safe-area-inset">
                    <x-section-nav class="pt-4">
                        <x-slot:title>
                            {{ __('Ratings & Reviews') }}
                        </x-slot:title>

                        <x-slot:action>
                            <x-section-nav-link href="{{ route('live-action.reviews', $liveAction) }}">{{ __('See All') }}</x-section-nav-link>
                        </x-slot:action>
                    </x-section-nav>

                    <div class="flex flex-row flex-wrap justify-between gap-4 pl-4 pr-4">
                        <div class="flex flex-col justify-end text-center">
                            <p class="font-bold text-6xl">{{ number_format($liveAction->mediaStat->rating_average, 1) }}</p>
                            <p class="font-bold text-sm text-secondary">{{ __('out of 5') }}</p>
                        </div>

                        <div class="flex flex-col justify-end items-center text-center">
                            @svg('star_fill', 'fill-current', ['width' => 32])
                            <p class="font-bold text-2xl">{{ number_format($liveAction->mediaStat->positivePercentage) }}%</p>
                            <p class="text-sm text-secondary">{{ $liveAction->mediaStat->sentiment }}</p>
                        </div>

                        <div class="flex flex-col justify-end items-center text-center">
                            @svg('heart_fill', 'fill-current', ['width' => 32])
                            <p class="font-bold text-2xl">{{ number_format($liveAction->mediaStat->favorite_share * 100) }}%</p>
                            <p class="text-sm text-secondary">{{ $liveAction->mediaStat->favorite_sentiment }}</p>
                        </div>

                        <div class="flex flex-col w-full justify-end text-right sm:w-auto">
                            <x-star-rating-bar :media-stat="$liveAction->mediaStat" />

                            <p class="text-sm text-secondary">{{ trans_choice('[0,1] Not enough ratings|[2,*] :x Ratings', $liveAction->mediaStat?->rating_count ?? 0, ['x' => number_format($liveAction->mediaStat?->rating_count ?? 0)]) }}</p>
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

                            <livewire:components.rating-input :model-id="$liveAction->id" :model-type="$liveAction->getMorphClass()" :rating="$userRating?->first()?->rating" :star-size="'md'" :review-box-id="$reviewBoxID" :rating-restriction="$ratingRestriction" :has-review="filled($userRating?->first()?->description)" />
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
                        <x-sections.reviews :model="$liveAction" :review-box-id="$reviewBoxID" />
                    </div>
                </section>

                <x-polls-section :model="$liveAction" />

                <section class="pb-8 xl:safe-area-inset">
                    <x-section-nav class="pt-4">
                        <x-slot:title>
                            {{ __('Information') }}
                        </x-slot:title>
                    </x-section-nav>

                    <div class="grid gap-4 pl-4 pr-4 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4">
                        <x-information-list id="type" title="{{ __('Type') }}" icon="{{ asset('images/symbols/tv_and_mediabox.svg') }}">
                            <x-slot:information>
                                {{ $liveAction->mediaType->name }}
                            </x-slot:information>

                            <x-slot:footer>
                                <p class="text-sm">{{ $liveAction->mediaType->description }}</p>
                            </x-slot:footer>
                        </x-information-list>

                        <x-information-list id="source" title="{{ __('Source') }}" icon="{{ asset('images/symbols/target.svg') }}">
                            <x-slot:information>
                                {{ $liveAction->source->name }}
                            </x-slot:information>

                            <x-slot:footer>
                                <p class="text-sm">{{ $liveAction->source->description }}</p>
                            </x-slot:footer>
                        </x-information-list>

                        <x-information-list id="genres" title="{{ __('Genres') }}" icon="{{ asset('images/symbols/theatermasks.svg') }}">
                            <x-slot:information>
                                {{ localized_list($liveAction->genres?->pluck('name')) ?: '-' }}
                            </x-slot:information>
                        </x-information-list>

                        <x-information-list id="themes" title="{{ __('Themes') }}" icon="{{ asset('images/symbols/crown.svg') }}">
                            <x-slot:information>
                                {{ localized_list($liveAction->themes?->pluck('name')) ?: '-' }}
                            </x-slot:information>
                        </x-information-list>

                        @if ($liveAction->media_type_id !== \App\Enums\TitleType::LiveActionMovie)
                            <x-information-list id="episodes" title="{{ __('Episodes') }}" icon="{{ asset('images/symbols/film.svg') }}">
                                <x-slot:information>
                                    {{ $liveAction->episode_count ?: '-' }}
                                </x-slot:information>

                                <x-slot:footer>
                                    @if ($liveAction->season_count > 0)
                                        <p class="text-sm">{{ trans_choice('[0,1] Across one season.|[2,*] Across :count seasons.', $liveAction->season_count, ['count' => $liveAction->season_count]) }}</p>
                                    @endif
                                </x-slot:footer>
                            </x-information-list>
                        @endif

                        <x-information-list id="duration" title="{{ __('Duration') }}" icon="{{ asset('images/symbols/hourglass.svg') }}">
                            <x-slot:information>
                                {{ $liveAction->duration_string ?: '-' }}
                            </x-slot:information>

                            <x-slot:footer>
                                @if (!empty($liveAction->duration) && $liveAction->episode_count > 1)
                                    <p class="text-sm">{{ __('With a total of :count.', ['count' => $liveAction->duration_total_string]) }}</p>
                                @endif
                            </x-slot:footer>
                        </x-information-list>

                        @if (!empty($liveAction->broadcast_string))
                            <x-information-list id="broadcast" title="{{ __('Broadcast') }}" icon="{{ asset('images/symbols/calendar_badge_clock.svg') }}">
                                <x-slot:information>
                                    {{ $liveAction->broadcast_string }}
                                </x-slot:information>

                                @if ($liveAction->status_id === \App\Enums\Status::LiveActionFinishedAiring)
                                    <x-slot:footer>
                                        <p class="text-sm">{{ __('The broadcasting of this series has ended.') }}</p>
                                    </x-slot:footer>
                                @elseif (!empty($liveAction->broadcast_date))
                                    <x-schedule-week :release-date="$liveAction->broadcast_date" />

                                    @if (!empty($liveAction->air_time))
                                        <x-slot:footer>
                                            <x-local-time :timestamp="$liveAction->broadcast_date->timestamp" />
                                        </x-slot:footer>
                                    @endif
                                @endif
                            </x-information-list>
                        @endif

                        <x-information-list id="aired" title="{{ __('Aired') }}" icon="{{ asset('images/symbols/calendar.svg') }}">
                            @if (!empty($liveAction->started_at))
                                @if (empty($liveAction->ended_at) || $liveAction->ended_at->equalTo($liveAction->started_at))
                                    <x-slot:information>
                                        🚀 {{ $liveAction->started_at->toFormattedDateString() }}
                                    </x-slot:information>

                                    <x-slot:footer>
                                        {{ __($liveAction->status->description) }}
                                    </x-slot:footer>
                                @else
                                    <div class="flex flex-col">
                                        <p class="font-semibold text-2xl">🚀 {{ $liveAction->started_at->toFormattedDateString() }}</p>

                                        @svg('dotted_line', 'fill-current', ['width' => '100%'])

                                        <p class="font-semibold text-2xl text-right">{{ $liveAction->ended_at->toFormattedDateString() }} 🏁</p>
                                    </div>
                                @endif
                            @else
                                <x-slot:information>
                                    -
                                </x-slot:information>
                                <x-slot:footer>
                                    {{ __('Airing dates are unknown.') }}
                                </x-slot:footer>
                            @endif
                        </x-information-list>

                        <x-information-list id="tvRating" title="{{ __('Rating') }}" icon="{{ asset('images/symbols/tv_rating.svg') }}">
                            <x-slot:information>
                                {{ $liveAction->tvRating->name }}
                            </x-slot:information>

                            <x-slot:footer>
                                <p class="text-sm">{{ $liveAction->tvRating->description }}.</p>
                            </x-slot:footer>
                        </x-information-list>

                        <x-information-list id="country" title="{{ __('Country') }}" icon="{{ asset('images/symbols/globe.svg') }}">
                            <x-slot:information>
                                {{ $liveAction->countryOfOrigin?->name ?: '-' }}
                            </x-slot:information>
                        </x-information-list>

                        <x-languages-card :model="$liveAction" :groups="[
                            __('Audio') => $liveAction->audioLanguages,
                            __('Subtitles') => $liveAction->subtitleLanguages,
                        ]" />
                    </div>
                </section>

                <x-cast-section :kind="\App\Enums\UserLibraryKind::LiveAction" :model="$liveAction" />

                <x-staff-section :kind="\App\Enums\UserLibraryKind::LiveAction" :model="$liveAction" />

                <x-songs-section :kind="\App\Enums\UserLibraryKind::LiveAction" :model="$liveAction" />

                <x-studios-section :kind="\App\Enums\UserLibraryKind::LiveAction" :model="$liveAction" />

                <div class="bg-tinted">
                    @if (!empty($studio))
                        <x-more-by-studio-section :kind="\App\Enums\UserLibraryKind::LiveAction" :model="$liveAction" :studio="$studio" />
                    @endif

                    <x-relations-section :kind="\App\Enums\UserLibraryKind::LiveAction" :related-kind="\App\Enums\UserLibraryKind::LiveAction" :model="$liveAction" />

                    <x-relations-section :kind="\App\Enums\UserLibraryKind::LiveAction" :related-kind="\App\Enums\UserLibraryKind::Anime" :model="$liveAction" />

                    <x-relations-section :kind="\App\Enums\UserLibraryKind::LiveAction" :related-kind="\App\Enums\UserLibraryKind::Manga" :model="$liveAction" />

                    <x-relations-section :kind="\App\Enums\UserLibraryKind::LiveAction" :related-kind="\App\Enums\UserLibraryKind::Game" :model="$liveAction" />

                    @if (!empty($liveAction->copyright))
                        <section class="border-t border-primary xl:safe-area-inset">
                            <div class="pt-4 pr-4 pb-4 pl-4">
                                <p class="text-sm text-secondary">{!! nl2br(e($liveAction->copyright)) !!}</p>
                            </div>
                        </section>
                    @endif
                </div>
            </div>
        </div>

        <x-reviews.report-modal />

        <livewire:components.review-box :review-box-id="$reviewBoxID" :model-id="$liveAction->id" :model-type="$liveAction->getMorphClass()" :user-rating="$userRating->first()" :rating-restriction="$ratingRestriction" />

        @if (!empty($liveAction->video_url))
            <x-dialog-modal id="trailer-video" maxWidth="2xl">
                <x-slot:title>
                    {{ $liveAction->title . ' Official Trailer' }}
                </x-slot:title>

                <x-slot:content>
                    <iframe
                        class="w-full aspect-video lazyload"
                        type="text/html"
                        allowfullscreen="allowfullscreen"
                        allow="fullscreen;"
                        data-size="auto"
                        src="https://www.youtube-nocookie.com/embed/{{ str($liveAction->video_url)->after('?v=') }}?autoplay=0&iv_load_policy=3&disablekb=1&color=red&rel=0&cc_load_policy=0&start=0&end=0&origin={{ config('app.url') }}&modestbranding=1&playsinline=1&loop=1&playlist={{ str($liveAction->video_url)->after('?v=') }}"
                    >
                    </iframe>
                </x-slot:content>

                <x-slot:footer>
                    <x-button x-on:click="$dispatch('close')">{{ __('Close') }}</x-button>
                </x-slot:footer>
            </x-dialog-modal>
        @endif

        @if ($addToLibraryStatus !== null)
            <x-dialog-modal id="add-to-library" maxWidth="md" :open="true">
                <x-slot:title>
                    {{ __('Confirm library addition') }}
                </x-slot:title>

                <x-slot:content>
                    <div class="pt-4 pb-4 pl-4 pr-4">
                        <p>{{ __('Are you sure you want to add ":title" to your :libraryStatus list?', ['title' => $liveAction->title, 'libraryStatus' => request()->query('add_to_library')]) }}</p>
                    </div>
                </x-slot:content>

                <x-slot:footer>
                    <div
                        class="flex justify-end gap-2"
                        x-data="addToLibraryPrompt({{ Js::from(['type' => $liveAction->getMorphClass(), 'id' => $liveAction->id, 'status' => $addToLibraryStatus->value]) }})"
                        x-on:library-updated.window="sync($event.detail)"
                        x-on:user-actions-failed.window="busy = false"
                    >
                        <x-outlined-button x-on:click="dismiss()" x-bind:disabled="busy">
                            {{ __('Cancel') }}
                        </x-outlined-button>

                        <x-button x-on:click="add()" x-bind:disabled="busy">
                            {{ __('Add') }}
                        </x-button>
                    </div>
                </x-slot:footer>
            </x-dialog-modal>
        @endif
    </main>
</x-base-layout>
