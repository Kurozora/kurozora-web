<x-base-layout>
    <x-slot:title>
        {!! __('Watch :x episode :y', ['x' => $anime->title, 'y' => $episode->number_total]) !!} | {!! $episode->title !!}
    </x-slot:title>

    <x-slot:description>
        {{ __('Watch English subbed anime episodes for free.') }}
        {{ $episode->synopsis }}
    </x-slot:description>

    <x-slot:meta>
        <meta property="og:title" content="{{ __(':x episode :y', ['x' => $anime->title, 'y' => $episode->number_total]) }} | {{ $episode->title }} — {{ config('app.name') }}" />
        <meta property="og:description" content="{{ $episode->synopsis ?? __('A community for anime fans with an extensive library of anime, manga, music, games, movies, specials, OVA, and ONA. Only on :x, the largest, free online anime, manga, game & music database in the world. Track, share and discover anime with friends.', ['x' => config('app.name')]) }}" />
        <meta property="og:image" content="{{ $episode->getFirstMediaFullUrl(\App\Enums\MediaCollection::Banner()) ?? $season->getFirstMediaFullUrl(\App\Enums\MediaCollection::Poster()) ?? asset('images/static/placeholders/episode_banner.webp') }}" />
        <meta property="og:type" content="video.episode" />
        <meta property="og:video:type" content="text/html">
        <meta property="video:series" content="{{ $anime->title }}" />
        <meta property="og:video:url" content="{{ route('embed.episodes', $episode) }}">
        <meta property="og:video:height" content="1080">
        <meta property="og:video:width" content="1920">
        <meta property="video:duration" content="{{ $episode->duration }}" />
        <meta property="video:release_date" content="{{ $episode->started_at?->toIso8601String() }}" />
        <meta property="twitter:title" content="{{ $episode->title }} — {{ config('app.name') }}" />
        <meta property="twitter:description" content="{{ $episode->synopsis }}" />
        <meta property="twitter:card" content="summary_large_image" />
        <meta property="twitter:image" content="{{ $episode->getFirstMediaFullUrl(\App\Enums\MediaCollection::Banner()) ?? $season->getFirstMediaFullUrl(\App\Enums\MediaCollection::Poster()) ?? asset('images/static/promotional/social_preview_icon_only.webp') }}" />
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
        @vite(['resources/css/watch.css', 'resources/css/chat.css'])
    </x-slot:styles>

    <x-slot:appArgument>
        episodes/{{ $episode->id }}
    </x-slot:appArgument>

    <x-slot:scripts>
        @vite(['resources/js/watch.js', 'resources/js/chat.js'])
    </x-slot:scripts>

    @php
        $episodeBannerSrcset = $episode->getFirstMedia(\App\Enums\MediaCollection::Banner)?->srcset();
        $seasonPosterSrcset = $season->getFirstMedia(\App\Enums\MediaCollection::Poster)?->srcset();
    @endphp

    <main x-data>
        <div
            class="relative w-full"
            x-bind:class="{'lg:pt-4': !theaterMode, '': theaterMode}"
{{--        preferredVideoSource: $persist(@entangle('preferredVideoSource').live),--}}
            x-data="{
                preferredVideoSource: $persist('Default'),
                sources: {{ Js::from($videos->keys()->all()) }},
                theaterMode: $persist(false),
                showChat: $persist(false)
            }"
            x-init="if (!sources.includes(preferredVideoSource) && {{ Js::from($defaultSource) }} !== null) preferredVideoSource = {{ Js::from($defaultSource) }}"
        >
            <div class="xl:safe-area-inset">
                <div
                    class="flex flex-col lg:flex-row"
                    x-bind:class="{'lg:pl-4 lg:pr-4 lg:gap-6': !theaterMode, '': theaterMode}"
                >
                    {{-- Video --}}
                    <section
                        class="w-full"
                        x-bind:class="{
                            'max-w-7xl': !theaterMode,
                            '': theaterMode || !showChat,
                            'lg:w-3/4': theaterMode && showChat
                        }"
                    >
                        <article
                            x-bind:style="theaterMode && {'height': '56.2vw', 'max-height': 'calc(100vh - 169px)'}"
                        >
                            <div
                                class="relative w-full h-full overflow-hidden z-0"
                                :class="{'lg:rounded-3xl lg:natural-shadow': !theaterMode, '': theaterMode}"
                                style="{{ $episode->getFirstMedia(\App\Enums\MediaCollection::Banner)?->cssColorDeclarations('background-color', 'background_color') ?? 'background-color: var(--bg-secondary-color);' }}"
                            >
                                <div class="relative w-full h-full overflow-hidden z-10">
                                    @foreach ($videos as $sourceKey => $video)
                                        <template x-if="preferredVideoSource === {{ Js::from($sourceKey) }}">
                                            <div class="w-full h-full">
                                                {!! $video->getEmbed(['currentTime' => $timestamp]) !!}
                                            </div>
                                        </template>
                                    @endforeach

                                    <template x-if="!sources.includes(preferredVideoSource)">
                                        <div class="w-full h-full">
                                            @if ($videos->isNotEmpty())
                                                {!! $videos->first()->getEmbed(['currentTime' => $timestamp]) !!}
                                            @elseif ($fallbackVideo)
                                                {!! $fallbackVideo->getEmbed(['currentTime' => $timestamp]) !!}
                                            @else
                                                <x-picture
                                                    class="h-full"
                                                    style="{{ $episode->getFirstMedia(\App\Enums\MediaCollection::Banner)?->cssColorDeclarations('background-color', 'background_color') ?? 'background-color: var(--bg-secondary-color);' }}"
                                                >
                                                    <img class="w-full h-full aspect-video object-cover lazyload" data-sizes="auto" data-src="{{ $episode->getFirstMediaFullUrl(\App\Enums\MediaCollection::Banner()) ?? $anime->getFirstMediaFullUrl(\App\Enums\MediaCollection::Banner()) ?? asset('images/static/placeholders/anime_banner.webp') }}" @if ($episodeBannerSrcset) data-srcset="{{ $episodeBannerSrcset }}" @endif alt="{{ $episode->title }} Banner" title="{{ $episode->title }}">
                                                </x-picture>
                                            @endif
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </article>
                    </section>

                    {{-- Chat Box --}}
                    <section
                        class="border border-primary overflow-hidden aspect-video"
                        x-bind:class="{
                            'lg:w-1/2 lg:rounded-3xl lg:shadow-md': !theaterMode,
                            'lg:w-1/4': theaterMode
                        }"
                        x-bind:style="theaterMode && {'height': '56.2vw', 'max-height': 'calc(100vh - 169px)'}"
                        x-show="theaterMode ? showChat : true"
                    >
                        <livewire:components.chat-box :model="$episode" />
                    </section>
                </div>
            </div>

            <div
                class="flex flex-col justify-between gap-6 pt-6 lg:flex-row"
                x-bind:class="{'': !theaterMode, 'lg:pt-4': theaterMode}"
            >
                <div
                    class="flex flex-col gap-6 lg:w-3/4"
                    x-bind:class="{'max-w-7xl': !theaterMode, '': theaterMode}"
                >
                    {{-- Bio lockup --}}
                    <section class="xl:safe-area-inset">
                        <div class="flex flex-row flex-wrap justify-between gap-1 pl-4 pr-4 sm:flex-nowrap lg:pr-0">
                            <div class="flex justify-between gap-1 w-full">
                                <div class="flex flex-nowrap">
                                    <picture
                                        class="relative shrink-0 w-28 h-40 mr-2 rounded-lg overflow-hidden"
                                        style="{{ $season->getFirstMedia(\App\Enums\MediaCollection::Poster)?->cssColorDeclarations('background-color', 'background_color') ?? 'background-color: var(--bg-secondary-color);' }}"
                                    >
                                        <img class="w-full h-full object-cover lazyload" data-sizes="auto" data-src="{{ $season->getFirstMediaFullUrl(\App\Enums\MediaCollection::Poster()) ?? $anime->getFirstMediaFullUrl(\App\Enums\MediaCollection::Poster()) ?? asset('images/static/placeholders/anime_poster.webp') }}" @if ($seasonPosterSrcset) data-srcset="{{ $seasonPosterSrcset }}" @endif alt="{{ $season->title }} Poster" title="{{ $season->title }}">

                                        <div class="absolute top-0 left-0 h-full w-full border border-solid border-black/20 rounded-lg"></div>
                                    </picture>

                                    <div class="flex flex-col gap-1">
                                        <p class="font-semibold text-lg leading-tight break-all">{{ $episode->title }}</p>
{{--                                    <p class="">6.1K Watched</p>--}}
                                        <p class="">{{ $episode->view_count ? __(':x views', ['x' => number_format($episode->view_count)]) . ' ' : '' }}<span>{{ $episode->started_at?->toFormattedDateString() }}</span></p>
                                    </div>
                                </div>

                                <div
                                    class="flex flex-nowrap justify-end gap-1 h-10"
                                    x-data="titleActions({{ Js::from(['type' => $anime->getMorphClass(), 'id' => $anime->id, 'tracking' => $isTracking, 'favorited' => false, 'reminded' => $isReminded]) }})"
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
                            </div>

                            <div class="w-full sm:w-auto">
                                <div class="flex flex-nowrap justify-end gap-1 h-10">
                                    {{-- Chat Toggle --}}
                                    <x-circle-button
                                        x-on:click="showChat = !showChat"
                                        x-bind:title="showChat ? '{{ __('Close Chat') }}' : '{{ __('Open Chat') }}'"
                                        x-show="theaterMode"
                                    >
                                        <template x-if="!showChat">
                                            @svg('bubble_left_and_bubble_right', 'fill-current', ['width' => '28'])
                                        </template>

                                        <template x-if="showChat">
                                            @svg('bubble_left_and_bubble_right_fill', 'fill-current', ['width' => '28'])
                                        </template>
                                    </x-circle-button>

                                    {{-- Video Source --}}
                                    <x-episode.video-sources :model="$episode" />

                                    {{-- Theater Mode --}}
                                    <x-circle-button
                                        x-on:click="theaterMode = !theaterMode"
                                        x-bind:title="theaterMode ? '{{ __('Theater Mode') }}' : '{{ __('Default Mode') }}'"
                                    >
                                        <template x-if="theaterMode">
                                            @svg('rectangle_inset_topleft_filled', 'fill-current', ['width' => '28'])
                                        </template>

                                        <template x-if="!theaterMode">
                                            @svg('rectangle_fill', 'fill-current', ['width' => '28'])
                                        </template>
                                    </x-circle-button>

                                    {{-- Nova --}}
                                    <x-nova-link :href="route('episodes.edit', $episode)">
                                        @svg('pencil', 'fill-current', ['width' => '44'])
                                    </x-nova-link>

                                    {{-- More Options --}}
                                    <x-dropdown align="right" width="48">
                                        <x-slot:trigger>
                                            <x-circle-button
                                                title="{{ __('More Settings') }}"
                                            >
                                                @svg('ellipsis', 'fill-current', ['width' => '28'])
                                            </x-circle-button>
                                        </x-slot:trigger>

                                        <x-slot:content>
                                            <button
                                                class="block w-full pl-4 pr-4 pt-2 pb-2 bg-secondary text-primary text-xs text-center font-semibold hover:bg-tertiary focus:bg-secondary"
                                                x-on:click="$dispatch('open-modal', { id: 'episode-share' })"
                                            >
                                                {{ __('Share') }}
                                            </button>

{{--                                        <button class="block w-full pl-4 pr-4 pt-2 pb-2 bg-secondary text-red-500 text-xs text-center font-semibold hover:bg-tertiary focus:bg-secondary">--}}
{{--                                            {{ __('Report') }}--}}
{{--                                        </button>--}}
                                        </x-slot:content>
                                    </x-dropdown>
                                </div>
                            </div>
                        </div>
                    </section>

                    <section id="badges" class="flex flex-row flex-nowrap whitespace-nowrap justify-between items-center text-center pt-4 pb-5 pl-4 pr-4 overflow-x-scroll no-scrollbar xl:safe-area-inset-scroll">
                        <div id="ratingBadge" class="flex-grow pr-12">
                            <a class="flex flex-col items-center no-external-icon" href="#ratingsAndReviews">
                                <p class="font-bold text-tint">
                                    {{ number_format($episode->mediaStat->rating_average, 1) }}
                                </p>

                                <x-star-rating-display :rating="$episode->mediaStat->rating_average" star-size="sm" />

                                <p class="text-sm text-secondary">{{ trans_choice('[0,1] Not enough ratings|[2,*] :x reviews', (int) $episode?->mediaStat?->rating_count, ['x' => number_shorten((int) $episode?->mediaStat?->rating_count, 0, true)]) }}</p>
                            </a>
                        </div>

                        <div id="seasonBadge" class="flex-grow px-12 border-l border-primary">
                            <a class="flex flex-col items-center" href="{{ route('anime.seasons', $anime) }}" wire:navigate>
                                <p class="font-bold">{{ __('#:x', ['x' => $season->number]) }}</p>
                                <p class="text-tint">
                                    @svg('tv_fill', 'fill-current', ['width' => '20'])
                                </p>
                                <p class="text-sm text-secondary">{{ __('Season') }}</p>
                            </a>
                        </div>

                        <div id="rankingBadge" class="flex-grow px-12 border-l border-primary">
                            <a class="flex flex-col items-center" href="{{ route('charts.top', App\Enums\ChartKind::Episodes) }}" wire:navigate>
                                <p class="font-bold">{{ trans_choice('{0} -|[1,*] #:x', $episode?->mediaStat?->rank_total ?? 0, ['x' => $episode?->mediaStat?->rank_total ?? 0]) }}</p>
                                <p class="text-tint">
                                    @svg('chart_bar_fill', 'fill-current', ['width' => '20'])
                                </p>
                                <p class="text-sm text-secondary">{{ __('Chart') }}</p>
                            </a>
                        </div>

                        @if ($previousEpisode)
                            <div id="previousEpisodeBadge" class="flex-grow px-12 border-l border-primary">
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
                            <div id="nextEpisodeBadge" class="flex-grow px-12 border-l border-primary">
                                <a class="flex flex-col items-center" href="{{ route('episodes.details', $nextEpisode) }}" wire:navigate>
                                    <p class="font-bold">{{ __('Episode :x', ['x' => $nextEpisode->number_total]) }}</p>
                                    <p class="text-tint">
                                        @svg('arrowshape_turn_up_forward_tv_fill', 'fill-current', ['width' => '20'])
                                    </p>
                                    <p class="text-sm text-secondary">{{ __('Next') }}</p>
                                </a>
                            </div>
                        @endif

                        <div id="animeBadge" class="flex-grow px-12 border-l border-primary">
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
                                <p class="font-bold text-sm text-secondary">{{ __('out of') }} 5</p>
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

                                <livewire:components.rating-input :model-id="$episode->id" :model-type="$episode->getMorphClass()" :rating="$userRating->first()?->rating" :star-size="'md'" :review-box-id="$reviewBoxID" />
                            </div>

                            <div class="flex justify-between">
                                <x-simple-button class="flex gap-1" x-on:click="Livewire.dispatch('show-review-box', { id: {{ Js::from($reviewBoxID) }} })">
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
                                    {{ $episode->duration_string ?? '-' }}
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
                </div>

                <div class="flex flex-col gap-4 pb-4 lg:w-1/4">
                    @if ($nextEpisode)
                        <x-episode.up-next :next-episode="$nextEpisode" />
                    @endif

                    <x-episode.suggested-episodes :title="$episode->title" :next-episode-id="$episode->next_episode_id" :refresh-url="$suggestedRefreshUrl" />
                </div>
            </div>
        </div>

        <x-reviews.report-modal />

        <livewire:components.review-box :review-box-id="$reviewBoxID" :model-id="$episode->id" :model-type="$episode->getMorphClass()" :user-rating="$userRating->first()" />

        <x-share-modal
            id="episode-share"
            :link="route('episodes.details', $episode)"
            :embed-link="route('embed.episodes', $episode)"
            :title="$episode->title"
            :image-url="$episode->getFirstMediaFullUrl(\App\Enums\MediaCollection::Banner()) ?? $anime->getFirstMediaFullUrl(\App\Enums\MediaCollection::Banner())"
            :type="'episode'"
        />
    </main>
</x-base-layout>
