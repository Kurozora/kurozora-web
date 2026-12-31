<x-base-layout>
    <x-slot:title>
        {!! $studio->name !!}
    </x-slot:title>

    <x-slot:description>
        {{ $studio->synopsis }}
    </x-slot:description>

    <x-slot:meta>
        <meta property="og:title" content="{{ $studio->name }} — {{ config('app.name') }}" />
        <meta property="og:description" content="{{ $studio->synopsis ?? __('A community for anime fans with an extensive library of anime, manga, music, games, movies, specials, OVA, and ONA. Only on :x, the largest, free online anime, manga, game & music database in the world. Track, share and discover anime with friends.', ['x' => config('app.name')]) }}" />
        <meta property="og:image" content="{{ $studio->getFirstMediaFullUrl(\App\Enums\MediaCollection::Profile()) ?? asset('images/placeholders/person_poster.webp') }}" />
        <meta property="og:type" content="profile" />
        <meta property="og:profile:username" content="{{ $studio->name }}" />
        <link rel="canonical" href="{{ route('studios.details', $studio) }}">
    </x-slot:meta>

    <x-slot:appArgument>
        studios/{{ $studio->id }}
    </x-slot:appArgument>

    <main x-data>
        <div class="pb-6">
            <section
                class="flex items-center justify-center relative pt-10 pb-10 pl-4 pr-4"
                style="height: 24rem; {{ $studio->getFirstMedia(\App\Enums\MediaCollection::Banner)?->cssColorDeclarations('background-color', 'background_color') ?? $studio->getFirstMedia(\App\Enums\MediaCollection::Profile)?->cssColorDeclarations('background-color', 'background_color') ?? 'background-color: var(--bg-secondary-color);' }}"
            >
                @if (!empty($bannerUrl))
                    @php
                        $bannerMedia = $studio->getFirstMedia(\App\Enums\MediaCollection::Banner);
                        $bannerSrcset = $bannerMedia?->srcset();
                    @endphp

                    <div class="absolute top-0 right-0 bottom-0 left-0 xl:safe-area-inset">
                        <img
                            class="w-full h-full object-cover lazyload"
                            data-sizes="auto"
                            data-src="{{ $bannerUrl }}"
                            @if ($bannerSrcset) data-srcset="{{ $bannerSrcset }}" data-parent-fit="cover" @endif
                            width="{{ $bannerMedia?->custom_properties['width'] ?? 1920 }}"
                            height="{{ $bannerMedia?->custom_properties['height'] ?? 1080 }}"
                            alt="{{ $studio->name }} Banner"
                            title="{{ $studio->name }}"
                        >
                    </div>

                    <x-background-extension :source="$bannerUrl" :srcset="$bannerSrcset" />
                @endif

                <x-edge-blur edge="bottom" :bar="false" />

                <div class="relative xl:safe-area-inset">
                    <div class="flex flex-col flex-wrap text-center items-center">
                        <picture
                            class="relative aspect-square rounded-full overflow-hidden"
                            style="height: 176px; {{ $studio->getFirstMedia(\App\Enums\MediaCollection::Profile)?->cssColorDeclarations('background-color', 'background_color') ?? 'background-color: var(--bg-secondary-color);' }}"
                        >
                            <img class="w-full h-full object-cover lazyload" data-sizes="auto" data-src="{{ $studio->getFirstMediaFullUrl(\App\Enums\MediaCollection::Profile()) ?? asset('images/placeholders/studio_profile.webp') }}" alt="{{ $studio->name }} Profile" title="{{ $studio->name }}">

                            <div class="absolute top-0 left-0 h-full w-full border-2 border-solid border-black/20 rounded-full"></div>
                        </picture>
                    </div>
                </div>

                <x-catalog-more-button :model="$studio" />

                <div class="absolute bottom-0 left-0 mb-4 ml-4 xl:safe-area-inset">
                    <div class="flex gap-2">
                        <p class="text-3xl font-bold">{{ $studio->name }}</p>

                        @can('contribute')
                            <x-circle-link href="{{ route('studios.edit', $studio) }}" rel="nofollow" :title="__('Edit')" wire:navigate>
                                @svg('pencil', 'fill-current', ['width' => '44'])
                            </x-circle-link>
                        @endcan

                        @can('edit-catalog')
                            <x-circle-link href="{{ route('studios.history', $studio) }}" rel="nofollow" :title="__('History')" wire:navigate>
                                @svg('list_bullet_rectangle', 'fill-current', ['width' => '44'])
                            </x-circle-link>
                        @endcan
                    </div>

                    @if (!empty($studio->founded_at))
                        <p class="text-lg">{{ __('Founded on :x', ['x' => $studio->founded_at->toFormattedDateString()]) }}</p>
                    @endif
                </div>
            </section>

            <section id="badges" class="flex flex-row flex-nowrap whitespace-nowrap justify-between items-center text-center pt-4 pb-5 pl-4 pr-4 overflow-x-scroll no-scrollbar xl:safe-area-inset-scroll">
                <div id="ratingBadge" class="grow pr-12">
                    <a class="flex flex-col items-center no-external-icon" href="#ratingsAndReviews">
                        <p class="font-bold text-tint">
                            {{ number_format($studio->mediaStat->rating_average, 1) }}
                        </p>

                        <x-star-rating-display :rating="$studio->mediaStat->rating_average" star-size="sm" />

                        <p class="text-sm text-secondary">{{ trans_choice('[0,1] Not enough ratings|[2,*] :x reviews', (int) $studio?->mediaStat?->rating_count, ['x' => number_shorten((int) $studio?->mediaStat?->rating_count, 0, true)]) }}</p>
                    </a>
                </div>

                <div id="rankingBadge" class="grow px-12 border-l border-primary">
                    <a class="flex flex-col items-center" href="{{ route('charts.top', App\Enums\ChartKind::Studios) }}" wire:navigate>
                        <p class="font-bold">{{ trans_choice('{0} -|[1,*] #:x', $studio?->mediaStat?->rank_total ?? 0, ['x' => $studio?->mediaStat?->rank_total ?? 0]) }}</p>
                        <p class="text-tint">
                            @svg('chart_bar_fill', 'fill-current', ['width' => '20'])
                        </p>
                        <p class="text-sm text-secondary">{{ __('Chart') }}</p>
                    </a>
                </div>

                <div id="tvRatingBadge" class="grow px-12 border-l border-primary">
                    <a class="flex flex-col items-center" href="#tvRating">
                        <p class="font-bold">{{ $studio->tvRating->name }}</p>
                        <p class="text-tint">
                            @svg('tv_fill', 'fill-current', ['width' => '20'])
                        </p>
                        <p class="text-sm text-secondary">{{ __('Rated') }}</p>
                    </a>
                </div>

                @if (!empty($studio->successor))
                    <div id="studioBadge" class="grow px-12 border-l border-primary">
                        <a class="flex flex-col items-center" href="{{ route('studios.details', $studio->successor) }}" wire:navigate>
                            <p class="font-bold">{{ $studio->successor->name }}</p>
                            <p class="text-tint">
                                @svg('building_2_fill', 'fill-current', ['width' => '20'])
                            </p>
                            <p class="text-sm text-secondary">{{ __('Successor') }}</p>
                        </a>
                    </div>
                @endif
            </section>

            @if ($studio->about)
                <section class="pt-4 pb-8 xl:safe-area-inset">
                    <x-section-nav class="pt-4">
                        <x-slot:title>
                            {{ __('About') }}
                        </x-slot:title>
                    </x-section-nav>

                    <x-truncated-text class="max-w-7xl ml-4 mr-4">
                        <x-slot:text>
                            {!! nl2br(e($studio->about)) !!}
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
                        <x-section-nav-link href="{{ route('studios.reviews', $studio) }}">{{ __('See All') }}</x-section-nav-link>
                    </x-slot:action>
                </x-section-nav>

                <div class="flex flex-row flex-wrap justify-between gap-4 pl-4 pr-4">
                    <div class="flex flex-col justify-end text-center">
                        <p class="font-bold text-6xl">{{ number_format($studio->mediaStat->rating_average, 1) }}</p>
                        <p class="font-bold text-sm text-secondary">{{ __('out of 5') }}</p>
                    </div>

                    <div class="flex flex-col justify-end items-center text-center">
                        @svg('star_fill', 'fill-current', ['width' => 32])
                        <p class="font-bold text-2xl">{{ number_format($studio->mediaStat->positivePercentage) }}%</p>
                        <p class="text-sm text-secondary">{{ $studio->mediaStat->sentiment }}</p>
                    </div>

                    <div class="flex flex-col justify-end items-center text-center">
                        @svg('heart_fill', 'fill-current', ['width' => 32])
                        <p class="font-bold text-2xl">{{ number_format($studio->mediaStat->favorite_share * 100) }}%</p>
                        <p class="text-sm text-secondary">{{ $studio->mediaStat->favorite_sentiment }}</p>
                    </div>

                    <div class="flex flex-col w-full justify-end text-right sm:w-auto">
                        <x-star-rating-bar :media-stat="$studio->mediaStat" />

                        <p class="text-sm text-secondary">{{ trans_choice('[0,1] Not enough ratings|[2,*] :x Ratings', $studio?->mediaStat?->rating_count ?? 0, ['x' => number_format($studio?->mediaStat?->rating_count ?? 0)]) }}</p>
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

                        <livewire:components.rating-input :model-id="$studio->id" :model-type="$studio->getMorphClass()" :rating="$userRating->first()?->rating" :star-size="'md'" :review-box-id="$reviewBoxID" :has-review="filled($userRating->first()?->description)" />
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
                    <x-sections.reviews :model="$studio" :review-box-id="$reviewBoxID" />
                </div>
            </section>

            <section class="pb-8 xl:safe-area-inset">
                <x-section-nav class="pt-4">
                    <x-slot:title>
                        {{ __('Information') }}
                    </x-slot:title>
                </x-section-nav>

                <div class="grid gap-4 pl-4 pr-4 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4">
                    <x-information-list id="aliases" title="{{ __('Aliases') }}" icon="{{ asset('images/symbols/person.svg') }}">
                        <x-slot:information>
                            @if (!empty($studio->japanese_name))
                                {{ __('Japanese: :x', ['x' => $studio->japanese_name]) }} <br />
                            @endif

                            @if (count(array_filter((array)$studio->alternative_names)))
                                {{ __('Nicknames: :x', ['x' => localized_list((array)$studio->alternative_names)]) }} <br />
                            @endif
                        </x-slot:information>
                    </x-information-list>

                    <x-information-list id="founded" title="{{ __('Founded') }}" icon="{{ asset('images/symbols/calendar.svg') }}">
                        <x-slot:information>
                            {{ $studio->founded_at?->toFormattedDateString() ?? '-' }}
                        </x-slot:information>

                        <x-slot:footer>
                            @if (!empty($studio->founded_at))
                                {{ __('The studio was founded :x years ago.', ['x' => $studio->founded_at?->age]) }}
                            @endif
                        </x-slot:footer>
                    </x-information-list>

                    <x-information-list id="defunct" title="{{ __('Defunct') }}" icon="{{ asset('images/symbols/calendar_badge_exclamationmark.svg') }}">
                        <x-slot:information>
                            {{ $studio->defunct_at?->toFormattedDateString() ?? '-' }}
                        </x-slot:information>

                        <x-slot:footer>
                            @if (!empty($studio->defunct_at))
                                {{ __('The studio has been defunct for :x years.', ['x' => $studio->defunct_at?->age]) }}
                            @endif
                        </x-slot:footer>
                    </x-information-list>

                    <x-information-list id="headquarters" title="{{ __('Headquarters') }}" icon="{{ asset('images/symbols/building_2.svg') }}">
                        <x-slot:information>
                            {{ $studio->address ?? '-' }}
                        </x-slot:information>
                    </x-information-list>

                    <x-information-list id="tvRating" title="{{ __('Rating') }}" icon="{{ asset('images/symbols/tv_rating.svg') }}">
                        <x-slot:information>
                            {{ $studio->tvRating->name }}
                        </x-slot:information>

                        <x-slot:footer>
                            <p class="text-sm">{{ $studio->tvRating->description }}.</p>
                        </x-slot:footer>
                    </x-information-list>

                    <x-information-list id="socialsURLs" title="{{ __('Socials') }}" icon="{{ asset('images/symbols/globe.svg') }}">
                        <x-slot:information>
                            @if (!empty($studio->social_urls))
                                <ul class="list-disc">
                                    @foreach ($studio->social_urls as $social_url)
                                        <li>
                                            <x-link href="{{ $social_url }}" target="_blank">
                                                {{ str_ireplace('www.', '', parse_url($social_url, PHP_URL_HOST)) ?? $social_url }}
                                            </x-link>
                                        </li>
                                    @endforeach
                                </ul>
                            @else
                                -
                            @endif
                        </x-slot:information>
                    </x-information-list>

                    <x-information-list id="websites" title="{{ __('Websites') }}" icon="{{ asset('images/symbols/safari.svg') }}">
                        <x-slot:information>
                            @if (!empty($studio->website_urls))
                                <ul class="list-disc">
                                    @foreach ($studio->website_urls as $website_url)
                                        <li>
                                            <x-link href="{{ $website_url }}" target="_blank">
                                                {{ str_ireplace('www.', '', parse_url($website_url, PHP_URL_HOST)) ?? $website_url }}
                                            </x-link>
                                        </li>
                                    @endforeach
                                </ul>
                            @else
                                -
                            @endif
                        </x-slot:information>
                    </x-information-list>
                </div>
            </section>

            <x-studio.media-section :studio="$studio" :type="\App\Models\Anime::class" />

            <x-studio.media-section :studio="$studio" :type="\App\Models\Manga::class" />

            <x-studio.media-section :studio="$studio" :type="\App\Models\Game::class" />

            <x-studio.media-section :studio="$studio" :type="\App\Models\LiveAction::class" />
        </div>

        <x-reviews.report-modal />

        <livewire:components.review-box :review-box-id="$reviewBoxID" :model-id="$studio->id" :model-type="$studio->getMorphClass()" :user-rating="$userRating?->first()" />
    </main>
</x-base-layout>
