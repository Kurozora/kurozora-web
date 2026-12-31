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
        <meta property="og:image" content="{{ $character->getFirstMediaFullUrl(\App\Enums\MediaCollection::Profile()) ?? asset('images/placeholders/person_poster.webp') }}" />
        <meta property="og:type" content="profile" />
        <meta property="og:profile:username" content="{{ $character->name }}" />
        <link rel="canonical" href="{{ route('characters.details', $character) }}">
    </x-slot:meta>

    <x-slot:appArgument>
        characters/{{ $character->id }}
    </x-slot:appArgument>

    @php
        $profileMedia = $character->getFirstMedia(\App\Enums\MediaCollection::Profile);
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
                            <img class="w-full h-full object-cover lazyload" style="object-position: {{ $profileMedia?->objectPositionStyle() ?? 'center' }};" data-sizes="auto" data-src="{{ $character->getFirstMediaFullUrl(\App\Enums\MediaCollection::Profile()) ?? asset('images/placeholders/person_poster.webp') }}" alt="{{ $character->name }} Profile Image" title="{{ $character->name }}">

                            <div class="absolute top-0 left-0 h-full w-full border-2 border-solid border-black/20 rounded-full"></div>
                        </picture>
                    </div>
                </div>

                <x-catalog-more-button :model="$character" />

                <div class="flex gap-2 absolute bottom-0 left-0 mb-4 ml-4 xl:safe-area-inset">
                    <p class="text-3xl font-bold">{{ $character->name }}</p>

                    @can('contribute')
                        <x-circle-link href="{{ route('characters.edit', $character) }}" rel="nofollow" :title="__('Edit')" wire:navigate>
                            @svg('pencil', 'fill-current', ['width' => '44'])
                        </x-circle-link>
                    @endcan

                    @can('edit-catalog')
                        <x-circle-link href="{{ route('characters.history', $character) }}" rel="nofollow" :title="__('History')" wire:navigate>
                            @svg('list_bullet_rectangle', 'fill-current', ['width' => '44'])
                        </x-circle-link>
                    @endcan
                </div>
            </section>

            @if (!empty($character->about))
                <section class="pt-4 pb-8 xl:safe-area-inset">
                    <x-section-nav class="pt-4">
                        <x-slot:title>
                            {{ __('About') }}
                        </x-slot:title>
                    </x-section-nav>

                    <x-truncated-text class="max-w-7xl ml-4 mr-4">
                        <x-slot:text>
                            {!! nl2br(e($character->about)) !!}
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
                        <x-section-nav-link href="{{ route('characters.reviews', $character) }}">{{ __('See All') }}</x-section-nav-link>
                    </x-slot:action>
                </x-section-nav>

                <div class="flex flex-row flex-wrap justify-between gap-4 pl-4 pr-4">
                    <div class="flex flex-col justify-end text-center">
                        <p class="font-bold text-6xl">{{ number_format($character->mediaStat->rating_average, 1) }}</p>
                        <p class="font-bold text-sm text-secondary">{{ __('out of 5') }}</p>
                    </div>

                    <div class="flex flex-col justify-end items-center text-center">
                        @svg('star_fill', 'fill-current', ['width' => 32])
                        <p class="font-bold text-2xl">{{ number_format($character->mediaStat->positivePercentage) }}%</p>
                        <p class="text-sm text-secondary">{{ $character->mediaStat->sentiment }}</p>
                    </div>

                    <div class="flex flex-col justify-end items-center text-center">
                        @svg('heart_fill', 'fill-current', ['width' => 32])
                        <p class="font-bold text-2xl">{{ number_format($character->mediaStat->favorite_share * 100) }}%</p>
                        <p class="text-sm text-secondary">{{ $character->mediaStat->favorite_sentiment }}</p>
                    </div>

                    <div class="flex flex-col w-full justify-end text-right sm:w-auto">
                        <x-star-rating-bar :media-stat="$character->mediaStat" />

                        <p class="text-sm text-secondary">{{ trans_choice('[0,1] Not enough ratings|[2,*] :x Ratings', $character?->mediaStat?->rating_count ?? 0, ['x' => number_format($character?->mediaStat?->rating_count ?? 0)]) }}</p>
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

                        <livewire:components.rating-input :model-id="$character->id" :model-type="$character->getMorphClass()" :rating="$userRating->first()?->rating" :star-size="'md'" :review-box-id="$reviewBoxID" :has-review="filled($userRating->first()?->description)" />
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
                    <x-sections.reviews :model="$character" :review-box-id="$reviewBoxID" />
                </div>
            </section>

            <section class="pb-8 xl:safe-area-inset">
                <x-section-nav class="pt-4">
                    <x-slot:title>
                        {{ __('Information') }}
                    </x-slot:title>
                </x-section-nav>

                <div class="grid gap-4 pl-4 pr-4 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4">
                    <x-information-list id="debut" title="{{ __('Debut') }}" icon="{{ asset('images/symbols/star.svg') }}">
                        <x-slot:information>
                            {{ $character->debut ?? '-' }}
                        </x-slot:information>

                        @if ($character->status)
                            <x-slot:footer>
                                @if ($character->status != \App\Enums\CharacterStatus::Unknown())
                                    {{ __('The character is :x.', ['x' => strtolower($character->status->description)]) }}
                                @endif
                            </x-slot:footer>
                        @endif
                    </x-information-list>

                    <x-information-list id="age" title="{{ __('Age') }}" icon="{{ asset('images/symbols/calendar.svg') }}">
                        <x-slot:information>
                            {{ $character->age_string ?? '-' }}
                        </x-slot:information>

                        <x-slot:footer>
                            {{ $character->birthdate . ($character->astrological_sign?->description ? ', ' . $character->astrological_sign?->description : '') }}
                        </x-slot:footer>
                    </x-information-list>

                    <x-information-list id="measurements" title="{{ __('Measurements') }}" icon="{{ asset('images/symbols/ruler.svg') }}">
                        <x-slot:information>
                            @if ($character->height_string )
                            {{ __('Height: :x', ['x' => $character->height_string]) }} <br />
                            @endif

                            @if ($character->weight_string)
                                {{ __('Weight: :x', ['x' => $character->weight_string]) }} <br />
                            @endif

                            @if ($character->bust)
                                {{ __('Bust: :x', ['x' => $character->bust]) }} <br />
                            @endif

                            @if ($character->waist)
                                {{ __('Waist: :x', ['x' => $character->waist]) }} <br />
                            @endif

                            @if ($character->hip)
                                {{ __('Hip: :x', ['x' => $character->hip]) }}
                            @endif
                        </x-slot:information>
                    </x-information-list>

                    <x-information-list id="characteristics" title="{{ __('Characteristics') }}" icon="{{ asset('images/symbols/list_bullet_rectangle.svg') }}">
                        <x-slot:information>
                            @if ($character->blood_type)
                                {{ __('Blood Type: :x', ['x' => $character->blood_type]) }} <br/>
                            @endif

                            @if ($character->favorite_food)
                                {{ __('Favorite Food: :x', ['x' => $character->favorite_food]) }} <br/>
                            @endif
                        </x-slot:information>
                    </x-information-list>
                </div>
            </section>

            <x-character.media-section :character="$character" :type="\App\Models\Anime::class" />

            <x-character.media-section :character="$character" :type="\App\Models\Episode::class" />

            <x-character.media-section :character="$character" :type="\App\Models\Manga::class" />

            <x-character.media-section :character="$character" :type="\App\Models\Game::class" />

            <x-character.media-section :character="$character" :type="\App\Models\LiveAction::class" />

            <x-character.media-section :character="$character" :type="\App\Models\Song::class" />

            <x-character.media-section :character="$character" :type="\App\Models\Person::class" />
        </div>

        <x-reviews.report-modal />

        <livewire:components.review-box :review-box-id="$reviewBoxID" :model-id="$character->id" :model-type="$character->getMorphClass()" :user-rating="$userRating?->first()" />
    </main>
</x-base-layout>
