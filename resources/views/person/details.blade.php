<x-base-layout>
    <x-slot:title>
        {!! $person->natural_name !!}
    </x-slot:title>

    <x-slot:description>
        {{ $metaDescription }}
    </x-slot:description>

    <x-slot:meta>
        <meta property="og:title" content="{{ $person->natural_name }} — {{ config('app.name') }}" />
        <meta property="og:description" content="{{ $metaDescription }}" />
        <meta property="og:image" content="{{ $person->getFirstMediaFullUrl(\App\Enums\MediaCollection::Profile()) ?? asset('images/placeholders/person_poster.webp') }}" />
        <meta property="og:type" content="profile" />
        <meta property="og:profile:username" content="{{ $person->full_name }}" />
        <link rel="canonical" href="{{ route('people.details', $person) }}">
    </x-slot:meta>

    <x-slot:appArgument>
        people/{{ $person->id }}
    </x-slot:appArgument>

    @php
        $profileMedia = $person->getFirstMedia(\App\Enums\MediaCollection::Profile);
    @endphp

    <main x-data>
        <div class="pb-6">
            <section
                class="flex items-center justify-center relative pt-10 pb-10 pl-4 pr-4"
                style="height: 24rem; {{ $profileMedia?->cssColorDeclarations('background-color', 'background_color') ?? 'background-color: var(--bg-secondary-color);' }}"
            >
                <x-edge-blur edge="bottom" :bar="false" />

                <div class="relative xl:safe-area-inset">
                    <div class="flex flex-col flex-wrap text-center items-center">
                        <picture
                            class="relative aspect-square rounded-full overflow-hidden"
                            style="height: 176px; {{ $profileMedia?->cssColorDeclarations('background-color', 'background_color') ?? 'background-color: var(--bg-secondary-color);' }}"
                        >
                            <img class="w-full h-full object-cover lazyload" style="object-position: {{ $profileMedia?->objectPositionStyle() ?? 'center' }};" data-sizes="auto" data-src="{{ $person->getFirstMediaFullUrl(\App\Enums\MediaCollection::Profile()) ?? asset('images/placeholders/person_poster.webp') }}" alt="{{ $person->full_name }} Profile Image" title="{{ $person->full_name }}">

                            <div class="absolute top-0 left-0 h-full w-full border-2 border-solid border-black/20 rounded-full"></div>
                        </picture>
                    </div>
                </div>

                <x-catalog-more-button :model="$person" />

                <div class="flex gap-2 absolute bottom-0 left-0 mb-4 ml-4 xl:safe-area-inset">
                    <p class="text-3xl font-bold">{{ $person->full_name }}</p>

                    @can('contribute')
                        <x-circle-link href="{{ route('people.edit', $person) }}" rel="nofollow" :title="__('Edit')" wire:navigate>
                            @svg('pencil', 'fill-current', ['width' => '44'])
                        </x-circle-link>
                    @endcan

                    @can('edit-catalog')
                        <x-circle-link href="{{ route('people.history', $person) }}" rel="nofollow" :title="__('History')" wire:navigate>
                            @svg('list_bullet_rectangle', 'fill-current', ['width' => '44'])
                        </x-circle-link>
                    @endcan
                </div>
            </section>

            @if ($person->about)
                <section class="pt-4 pb-8 xl:safe-area-inset">
                    <x-section-nav class="pt-4">
                        <x-slot:title>
                            {{ __('About') }}
                        </x-slot:title>
                    </x-section-nav>

                    <x-truncated-text class="max-w-7xl ml-4 mr-4">
                        <x-slot:text>
                            {!! nl2br(e($person->about)) !!}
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
                        <x-section-nav-link href="{{ route('people.reviews', $person) }}">{{ __('See All') }}</x-section-nav-link>
                    </x-slot:action>
                </x-section-nav>

                <div class="flex flex-row flex-wrap justify-between gap-4 pl-4 pr-4">
                    <div class="flex flex-col justify-end text-center">
                        <p class="font-bold text-6xl">{{ number_format($person->mediaStat->rating_average, 1) }}</p>
                        <p class="font-bold text-sm text-secondary">{{ __('out of 5') }}</p>
                    </div>

                    <div class="flex flex-col justify-end items-center text-center">
                        @svg('star_fill', 'fill-current', ['width' => 32])
                        <p class="font-bold text-2xl">{{ number_format($person->mediaStat->positivePercentage) }}%</p>
                        <p class="text-sm text-secondary">{{ $person->mediaStat->sentiment }}</p>
                    </div>

                    <div class="flex flex-col justify-end items-center text-center">
                        @svg('heart_fill', 'fill-current', ['width' => 32])
                        <p class="font-bold text-2xl">{{ number_format($person->mediaStat->favorite_share * 100) }}%</p>
                        <p class="text-sm text-secondary">{{ $person->mediaStat->favorite_sentiment }}</p>
                    </div>

                    <div class="flex flex-col w-full justify-end text-right sm:w-auto">
                        <x-star-rating-bar :media-stat="$person->mediaStat" />

                        <p class="text-sm text-secondary">{{ trans_choice('[0,1] Not enough ratings|[2,*] :x Ratings', $person?->mediaStat?->rating_count ?? 0, ['x' => number_format($person?->mediaStat?->rating_count ?? 0)]) }}</p>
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

                        <livewire:components.rating-input :model-id="$person->id" :model-type="$person->getMorphClass()" :rating="$userRating->first()?->rating" :star-size="'md'" :review-box-id="$reviewBoxID" :has-review="filled($userRating->first()?->description)" />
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
                    <x-sections.reviews :model="$person" :review-box-id="$reviewBoxID" />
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
                            @if (!empty($person->full_name))
                                {{ __('Name: :x', ['x' => $person->full_name]) }} <br />
                            @endif

                            @if (!empty($person->full_given_name))
                            {{ __('Given name: :x', ['x' => $person->full_given_name]) }} <br />
                            @endif

                            @if (count(array_filter((array)$person->alternative_names)))
                                {{ __('Nicknames: :x', ['x' => localized_list((array)$person->alternative_names)]) }} <br />
                            @endif
                        </x-slot:information>
                    </x-information-list>

                    <x-information-list id="age" title="{{ __('Age') }}" icon="{{ asset('images/symbols/calendar.svg') }}">
                        <x-slot:information>
                            {{ $person->age_string ?? '-' }}
                        </x-slot:information>

                        <x-slot:footer>
                            {{ $person->birthdate?->format() }}{{ $person->astrological_sign?->description ? ', ' . $person->astrological_sign?->description : '' }}
                        </x-slot:footer>
                    </x-information-list>

                    <x-information-list id="website" title="{{ __('Websites') }}" icon="{{ asset('images/symbols/safari.svg') }}">
                        <x-slot:information>
                            @if (!empty($person->website_urls))
                                <ul class="list-disc">
                                    @foreach ($person->website_urls as $website_url)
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

            <x-person.media-section :person="$person" :type="\App\Models\Anime::class" />

            <x-person.media-section :person="$person" :type="\App\Models\Episode::class" />

            <x-person.media-section :person="$person" :type="\App\Models\Manga::class" />

            <x-person.media-section :person="$person" :type="\App\Models\Game::class" />

            <x-person.media-section :person="$person" :type="\App\Models\LiveAction::class" />

            <x-person.media-section :person="$person" :type="\App\Models\Song::class" />

            <x-person.media-section :person="$person" :type="\App\Models\Character::class" />

            @if ($person->relationships->isNotEmpty())
                <div class="bg-tinted">
                    <section class="pb-8">
                        <x-section-nav class="pt-4 xl:safe-area-inset-scroll">
                            <x-slot:title>
                                {{ __('Relationships') }}
                            </x-slot:title>
                        </x-section-nav>

                        <x-rows.relationship-lockup :relationships="$person->relationships" />
                    </section>
                </div>
            @endif
        </div>

        <x-reviews.report-modal />

        <livewire:components.review-box :review-box-id="$reviewBoxID" :model-id="$person->id" :model-type="$person->getMorphClass()" :user-rating="$userRating?->first()" />
    </main>
</x-base-layout>
