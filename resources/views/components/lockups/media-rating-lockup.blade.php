@props(['mediaRating', 'isRow' => true])

@php
    $class = $isRow ? 'lockup-detail' : 'lockup-detail-grid';
    $ratedModel = $mediaRating->model;
    $posterSrcset = $ratedModel instanceof \Spatie\MediaLibrary\HasMedia ? $ratedModel->getFirstMedia(\App\Enums\MediaCollection::Poster)?->srcset() : null;
    $bannerSrcset = $ratedModel instanceof \Spatie\MediaLibrary\HasMedia ? $ratedModel->getFirstMedia(\App\Enums\MediaCollection::Banner)?->srcset() : null;
@endphp

<div {{ $attributes->merge(['class' => $class]) }}>
    @switch($mediaRating->model_type)
        @case(\App\Models\Anime::class)
            <div class="flex flex-nowrap gap-2">
                <picture
                    class="relative shrink-0 w-28 h-40 rounded-lg overflow-hidden"
                    style="{{ $mediaRating->model->getFirstMedia(\App\Enums\MediaCollection::Poster)?->cssColorDeclarations('background-color', 'background_color') ?? 'background-color: var(--bg-secondary-color);' }}"
                >
                    <img class="w-full h-full object-cover lazyload" data-sizes="auto" data-src="{{ $mediaRating->model->getFirstMediaFullUrl(\App\Enums\MediaCollection::Poster()) ?? asset('images/static/placeholders/anime_poster.webp') }}" @if ($posterSrcset) data-srcset="{{ $posterSrcset }}" @endif alt="{{ $mediaRating->model->title }} Poster" title="{{ $mediaRating->model->title }}">

                    <div class="absolute top-0 left-0 h-full w-full border border-solid border-black/20 rounded-lg"></div>
                </picture>

                <a class="absolute w-full h-full" href="{{ route('anime.details', $mediaRating->model) }}" wire:navigate></a>

                <div class="flex flex-col items-baseline w-full">
                    <div class="flex justify-between gap-2 w-full">
                        <p class="inline-flex items-center text-sm font-semibold break-all overflow-hidden">{{ $mediaRating->model->title }}</p>

                        <p class="text-sm text-secondary whitespace-nowrap" title="{{ $mediaRating->created_at->toFormattedDateString() }}">{{ $mediaRating->created_at->toFormattedDateString() }}</p>
                    </div>

                    <div>
                        <x-star-rating-display :rating="$mediaRating->rating" star-size="sm" />
                    </div>

                    <div class="mt-1 w-full">
                        <x-truncated-text>
                            <x-slot:text>
                                {!! nl2br(e($mediaRating->description)) !!}
                            </x-slot:text>
                        </x-truncated-text>
                    </div>
                </div>
            </div>
            @break
        @case(\App\Models\Character::class)
            <div class="flex flex-nowrap gap-2">
                <picture
                    class="relative shrink-0 w-28 aspect-square rounded-full overflow-hidden"
                    style="{{ $mediaRating->model->getFirstMedia(\App\Enums\MediaCollection::Profile)?->cssColorDeclarations('background-color', 'background_color') ?? 'background-color: var(--bg-secondary-color);' }}"
                >
                    <img class="w-full h-full object-cover lazyload" data-sizes="auto" data-src="{{ $mediaRating->model->getFirstMediaFullUrl(\App\Enums\MediaCollection::Profile()) ?? asset('images/static/placeholders/person_poster.webp') }}" alt="{{ $mediaRating->model->name }} Profile Image" title="{{ $mediaRating->model->name }}">

                    <div class="absolute top-0 left-0 h-full w-full border border-solid border-black/20 rounded-full"></div>
                </picture>

                <a class="absolute w-full h-full" href="{{ route('characters.details', $mediaRating->model) }}" wire:navigate></a>

                <div class="flex flex-col items-baseline w-full">
                    <div class="flex justify-between gap-2 w-full">
                        <p class="inline-flex items-center text-sm font-semibold break-all overflow-hidden">{{ $mediaRating->model->name }}</p>

                        <p class="text-sm text-secondary whitespace-nowrap" title="{{ $mediaRating->created_at->toFormattedDateString() }}">{{ $mediaRating->created_at->toFormattedDateString() }}</p>
                    </div>

                    <div>
                        <x-star-rating-display :rating="$mediaRating->rating" star-size="sm" />
                    </div>

                    <div class="mt-1 w-full">
                        <x-truncated-text>
                            <x-slot:text>
                                {!! nl2br(e($mediaRating->description)) !!}
                            </x-slot:text>
                        </x-truncated-text>
                    </div>
                </div>
            </div>
            @break
        @case(\App\Models\Episode::class)
            <div class="flex flex-nowrap gap-2">
                <picture
                    class="relative shrink-0 w-28 aspect-video rounded-lg overflow-hidden"
                    style="{{ $mediaRating->model->getFirstMedia(\App\Enums\MediaCollection::Banner)?->cssColorDeclarations('background-color', 'background_color') ?? 'background-color: var(--bg-secondary-color);' }}"
                >
                    <img class="w-full h-full object-cover lazyload" data-sizes="auto" data-src="{{ $mediaRating->model->getFirstMediaFullUrl(\App\Enums\MediaCollection::Banner()) ?? asset('images/static/placeholders/episode_banner.webp') }}" @if ($bannerSrcset) data-srcset="{{ $bannerSrcset }}" @endif alt="{{ $mediaRating->model->title }} Banner" title="{{ $mediaRating->model->title }}">

                    <div class="absolute top-0 left-0 h-full w-full border border-solid border-black/20 rounded-lg"></div>
                </picture>

                <a class="absolute w-full h-full" href="{{ route('episodes.details', $mediaRating->model) }}" wire:navigate></a>

                <div class="flex flex-col items-baseline w-full">
                    <div class="flex justify-between gap-2 w-full">
                        <p class="inline-flex items-center text-sm font-semibold break-all overflow-hidden">{{ $mediaRating->model->title }}</p>

                        <p class="text-sm text-secondary whitespace-nowrap" title="{{ $mediaRating->created_at->toFormattedDateString() }}">{{ $mediaRating->created_at->toFormattedDateString() }}</p>
                    </div>

                    <div>
                        <x-star-rating-display :rating="$mediaRating->rating" star-size="sm" />
                    </div>

                    <div class="mt-1 w-full">
                        <x-truncated-text>
                            <x-slot:text>
                                {!! nl2br(e($mediaRating->description)) !!}
                            </x-slot:text>
                        </x-truncated-text>
                    </div>
                </div>
            </div>
            @break
        @case(\App\Models\Game::class)
            <div class="flex flex-nowrap gap-2">
                <picture
                    class="relative shrink-0 w-28 h-28 rounded-3xl overflow-hidden"
                    style="{{ $mediaRating->model->getFirstMedia(\App\Enums\MediaCollection::Poster)?->cssColorDeclarations('background-color', 'background_color') ?? 'background-color: var(--bg-secondary-color);' }}"
                >
                    <img class="w-full h-full object-cover lazyload" data-sizes="auto" data-src="{{ $mediaRating->model->getFirstMediaFullUrl(\App\Enums\MediaCollection::Poster()) ?? asset('images/static/placeholders/anime_poster.webp') }}" @if ($posterSrcset) data-srcset="{{ $posterSrcset }}" @endif alt="{{ $mediaRating->model->title }} Poster" title="{{ $mediaRating->model->title }}">

                    <div class="absolute top-0 left-0 h-full w-full border border-solid border-black/20 rounded-3xl"></div>
                </picture>

                <a class="absolute w-full h-full" href="{{ route('games.details', $mediaRating->model) }}" wire:navigate></a>

                <div class="flex flex-col items-baseline w-full">
                    <div class="flex justify-between gap-2 w-full">
                        <p class="inline-flex items-center text-sm font-semibold break-all overflow-hidden">{{ $mediaRating->model->title }}</p>

                        <p class="text-sm text-secondary whitespace-nowrap" title="{{ $mediaRating->created_at->toFormattedDateString() }}">{{ $mediaRating->created_at->toFormattedDateString() }}</p>
                    </div>

                    <div>
                        <x-star-rating-display :rating="$mediaRating->rating" star-size="sm" />
                    </div>

                    <div class="mt-1 w-full">
                        <x-truncated-text>
                            <x-slot:text>
                                {!! nl2br(e($mediaRating->description)) !!}
                            </x-slot:text>
                        </x-truncated-text>
                    </div>
                </div>
            </div>
            @break
        @case(\App\Models\Manga::class)
            <div class="flex flex-nowrap gap-2">
                <svg
                    class="relative shrink-0 w-28 h-40 overflow-hidden"
                    style="{{ $mediaRating->model->getFirstMedia(\App\Enums\MediaCollection::Poster)?->cssColorDeclarations('background-color', 'background_color') ?? 'background-color: var(--bg-secondary-color);' }}"
                >
                    <rect width="100%" height="100%" style="{{ $mediaRating->model->getFirstMedia(\App\Enums\MediaCollection::Poster)?->cssColorDeclarations('fill', 'background_color') ?? 'fill: var(--bg-secondary-color);' }}" mask="url(#svg-mask-book-cover)" />

                    <foreignObject width="112" height="160" mask="url(#svg-mask-book-cover)">
                        <img class="h-full w-full object-cover lazyload" data-sizes="auto" data-src="{{ $mediaRating->model->getFirstMediaFullUrl(\App\Enums\MediaCollection::Poster()) ?? asset('images/static/placeholders/anime_poster.webp') }}" @if ($posterSrcset) data-srcset="{{ $posterSrcset }}" @endif alt="{{ $mediaRating->model->title }} Poster" title="{{ $mediaRating->model->title }}" />
                    </foreignObject>

                    <g opacity="0.40">
                        <use fill-opacity="0.03" fill="url(#svg-pattern-book-cover-1)" fill-rule="evenodd" xlink:href="#svg-rect-book-cover" />
                        <use fill-opacity="1" fill="url(#svg-linearGradient-book-cover-1)" fill-rule="evenodd" style="mix-blend-mode: lighten;" xlink:href="#svg-rect-book-cover" />
                        <use fill-opacity="1" fill="black" filter="url(#svg-filter-book-cover-1)" xlink:href="#svg-rect-book-cover" />
                    </g>
                </svg>

                <a class="absolute w-full h-full" href="{{ route('manga.details', $mediaRating->model) }}" wire:navigate></a>

                <div class="flex flex-col items-baseline w-full">
                    <div class="flex justify-between gap-2 w-full">
                        <p class="inline-flex items-center text-sm font-semibold break-all overflow-hidden">{{ $mediaRating->model->title }}</p>

                        <p class="text-sm text-secondary whitespace-nowrap" title="{{ $mediaRating->created_at->toFormattedDateString() }}">{{ $mediaRating->created_at->toFormattedDateString() }}</p>
                    </div>

                    <div>
                        <x-star-rating-display :rating="$mediaRating->rating" star-size="sm" />
                    </div>

                    <div class="mt-1 w-full">
                        <x-truncated-text>
                            <x-slot:text>
                                {!! nl2br(e($mediaRating->description)) !!}
                            </x-slot:text>
                        </x-truncated-text>
                    </div>
                </div>
            </div>
            @break
        @case(\App\Models\Person::class)
            <div class="flex flex-nowrap gap-2">
                <picture
                    class="relative shrink-0 w-28 aspect-square rounded-full overflow-hidden"
                    style="{{ $mediaRating->model->getFirstMedia(\App\Enums\MediaCollection::Profile)?->cssColorDeclarations('background-color', 'background_color') ?? 'background-color: var(--bg-secondary-color);' }}"
                >
                    <img class="w-full h-full object-cover lazyload" data-sizes="auto" data-src="{{ $mediaRating->model->getFirstMediaFullUrl(\App\Enums\MediaCollection::Profile()) ?? asset('images/static/placeholders/person_poster.webp') }}" alt="{{ $mediaRating->model->full_name }} Profile Image" title="{{ $mediaRating->model->full_name }}">

                    <div class="absolute top-0 left-0 h-full w-full border border-solid border-black/20 rounded-full"></div>
                </picture>

                <a class="absolute w-full h-full" href="{{ route('people.details', $mediaRating->model) }}" wire:navigate></a>

                <div class="flex flex-col items-baseline w-full">
                    <div class="flex justify-between gap-2 w-full">
                        <p class="inline-flex items-center text-sm font-semibold break-all overflow-hidden">{{ $mediaRating->model->full_name }}</p>

                        <p class="text-sm text-secondary whitespace-nowrap" title="{{ $mediaRating->created_at->toFormattedDateString() }}">{{ $mediaRating->created_at->toFormattedDateString() }}</p>
                    </div>

                    <div>
                        <x-star-rating-display :rating="$mediaRating->rating" star-size="sm" />
                    </div>

                    <div class="mt-1 w-full">
                        <x-truncated-text>
                            <x-slot:text>
                                {!! nl2br(e($mediaRating->description)) !!}
                            </x-slot:text>
                        </x-truncated-text>
                    </div>
                </div>
            </div>
            @break
        @case(\App\Models\Song::class)
            <div
                class="flex flex-nowrap gap-2"
                @if (!empty($mediaRating->model->am_id)) data-music-song data-am-id="{{ $mediaRating->model->am_id }}" @endif
            >
                <x-picture class="relative shrink-0 w-28 aspect-square rounded-lg overflow-hidden">
                    <img class="w-full h-full object-cover bg-[#A660B2]"
                         width="320" height="320"
                         src="{{ $mediaRating->model->getFirstMediaFullUrl(\App\Enums\MediaCollection::Artwork()) ?? asset('images/static/placeholders/music_album.webp') }}"
                         title="{{ $mediaRating->model->title }}"
                         alt="{{ $mediaRating->model->title }}"
                    >

                    <div class="absolute top-0 left-0 h-full w-full border border-solid border-black/20 rounded-lg"></div>

                    @if (!empty($mediaRating->model->am_id))
                        <div class="absolute top-0 bottom-0 left-0 right-0">
                            <div class="flex flex-col justify-center items-center h-full">
                                <button
                                    type="button"
                                    data-music-play
                                    title="{{ __('Play') }}"
                                    class="inline-flex items-center pt-3 pr-3 pb-3 pl-3 bg-blur backdrop-blur border border-transparent rounded-full font-semibold text-xs uppercase tracking-widest shadow-md hover:bg-tint-800 hover:btn-text-tinted active:bg-tint active:btn-text-tinted focus:outline-none transition ease-in-out duration-150"
                                >
                                    <span data-music-icon="play">@svg('play_fill', 'fill-current', ['width' => '18'])</span>
                                    <span data-music-icon="pause" class="hidden">@svg('pause_fill', 'fill-current', ['width' => '18'])</span>
                                </button>
                            </div>
                        </div>
                    @endif
                </x-picture>

                <div class="relative flex flex-col items-baseline w-full">
                    <a class="absolute w-full h-full" href="{{ route('songs.details', $mediaRating->model) }}" wire:navigate></a>

                    <div class="flex justify-between gap-2 w-full">
                        <p class="inline-flex items-center text-sm font-semibold break-all overflow-hidden">{{ $mediaRating->model->title }}</p>

                        <p class="text-sm text-secondary whitespace-nowrap" title="{{ $mediaRating->created_at->toFormattedDateString() }}">{{ $mediaRating->created_at->toFormattedDateString() }}</p>
                    </div>

                    <div>
                        <x-star-rating-display :rating="$mediaRating->rating" star-size="sm" />
                    </div>

                    <div class="mt-1 w-full">
                        <x-truncated-text>
                            <x-slot:text>
                                {!! nl2br(e($mediaRating->description)) !!}
                            </x-slot:text>
                        </x-truncated-text>
                    </div>
                </div>
            </div>
            @break
        @case(\App\Models\Studio::class)
            <div class="flex flex-nowrap gap-2">
                <picture
                    class="relative shrink-0 w-28 h-28 rounded-full overflow-hidden"
                    style="{{ $mediaRating->model->getFirstMedia(\App\Enums\MediaCollection::Profile)?->cssColorDeclarations('background-color', 'background_color') ?? 'background-color: var(--bg-secondary-color);' }}"
                >
                    <img class="w-full h-full object-cover lazyload" data-sizes="auto" data-src="{{ $mediaRating->model->getFirstMediaFullUrl(\App\Enums\MediaCollection::Profile()) ?? asset('images/static/placeholders/studio_profile.webp') }}" alt="{{ $mediaRating->model->name }} Logo" title="{{ $mediaRating->model->name }}">

                    <div class="absolute top-0 left-0 h-full w-full border-2 border-solid border-black/20 rounded-full"></div>
                </picture>

                <a class="absolute w-full h-full" href="{{ route('studios.details', $mediaRating->model) }}" wire:navigate></a>

                <div class="flex flex-col items-baseline w-full">
                    <div class="flex justify-between gap-2 w-full">
                        <p class="inline-flex items-center text-sm font-semibold break-all overflow-hidden">{{ $mediaRating->model->name }}</p>

                        <p class="text-sm text-secondary whitespace-nowrap" title="{{ $mediaRating->created_at->toFormattedDateString() }}">{{ $mediaRating->created_at->toFormattedDateString() }}</p>
                    </div>

                    <div>
                        <x-star-rating-display :rating="$mediaRating->rating" star-size="sm" />
                    </div>

                    <div class="mt-1 w-full">
                        <x-truncated-text>
                            <x-slot:text>
                                {!! nl2br(e($mediaRating->description)) !!}
                            </x-slot:text>
                        </x-truncated-text>
                    </div>
                </div>
            </div>
        @break
        @default
            @if (app()->isLocal())
                {{ 'Unhandled type: ' . $mediaRating->model_type }}
            @endif
    @endswitch
</div>
