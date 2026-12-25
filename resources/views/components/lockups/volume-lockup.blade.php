@props(['volume', 'fallbackPosterUrl' => null, 'isRow' => true])

@php
    $class = $isRow ? 'lockup-poster' : 'lockup-poster-grid';
    $title = $volume->display_title;
    $label = $volume->label;
    $posterMedia = $volume->getFirstMedia(\App\Enums\MediaCollection::Poster);
    $posterFullUrl = $posterMedia?->getFullUrl() ?: $fallbackPosterUrl;
    $posterSrcset = $posterMedia?->srcset($posterFullUrl);
    $isRead = (bool) $volume->is_read;
@endphp

<div {{ $attributes->merge(['class' => $class]) }} wire:key="volume-{{ $volume->id }}">
    <div class="flex flex-nowrap gap-2">
        <picture
            class="relative shrink-0 w-28 h-40 rounded-lg overflow-hidden"
            style="{{ $posterMedia?->cssColorDeclarations('background-color', 'background_color') ?? 'background-color: var(--bg-secondary-color);' }}"
        >
            <img class="w-full h-full object-cover lazyload @if (!$posterMedia) opacity-40 @endif" data-sizes="auto" data-src="{{ $posterFullUrl ?? asset('images/placeholders/anime_poster.webp') }}" @if ($posterSrcset) data-srcset="{{ $posterSrcset }}" @endif alt="{{ $title }}" title="{{ $title }}">

            @if (!$posterMedia)
                <div class="absolute inset-0 flex items-center justify-center">
                    <p class="text-3xl font-bold">{{ $volume->number_label }}</p>
                </div>
            @endif

            <div class="absolute top-0 left-0 h-full w-full border border-solid border-black/20 rounded-lg"></div>
        </picture>

        <a class="absolute w-full h-full" href="{{ route('volumes.details', $volume) }}" wire:navigate></a>

        <div class="flex flex-col w-full justify-between">
            <div>
                <p class="text-xs leading-tight opacity-75 line-clamp-2" title="{{ $label }}">{{ $label }}</p>
                <p class="leading-tight line-clamp-2" title="{{ $title }}">{{ $title }}</p>
            </div>

            <div class="flex flex-wrap gap-1.5 justify-between">
                <div class="flex flex-wrap w-full justify-between">
                    <p class="text-sm opacity-75">{{ __('Released') }}</p>
                    <p class="text-sm">{{ $volume->released_at?->toFormattedDateString() ?? '—' }}</p>
                </div>

                <x-hr class="w-full" />

                <div class="flex flex-wrap w-full justify-between">
                    <p class="text-sm opacity-75">{{ __('Chapters') }}</p>
                    <p class="text-sm">
                        @if (!$isRead && $volume->read_chapters_count && $volume->chapters_count)
                            {{ __(':x / :y read', ['x' => $volume->read_chapters_count, 'y' => $volume->chapters_count]) }}
                        @else
                            {{ $volume->chapters_count ?: '—' }}
                        @endif
                    </p>
                </div>

                @auth
                    <x-hr class="w-full" />

                    <x-manga-read-button class="relative z-1" event="manga-volume-read" :id="$volume->id" :is-read="$isRead" />
                @endauth
            </div>
        </div>
    </div>
</div>
