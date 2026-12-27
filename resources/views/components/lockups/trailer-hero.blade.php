@props(['video'])

@php
    $title = $video?->videoable;

    $bannerUrl = $title?->getFirstMediaFullUrl(\App\Enums\MediaCollection::Banner())
        ?? $title?->getFirstMediaFullUrl(\App\Enums\MediaCollection::Poster())
        ?? asset('images/placeholders/anime_banner.webp');

    $bannerSrcset = ($title?->getFirstMedia(\App\Enums\MediaCollection::Banner) ?? $title?->getFirstMedia(\App\Enums\MediaCollection::Poster))?->srcset();
@endphp

@if (!empty($title))
    <div
        class="pl-4 pr-4"
        data-trailer-hero
        data-code="{{ $video->code }}"
        data-poster="{{ $bannerUrl }}"
    >
        <div class="flex flex-col gap-4 2xl:flex-row 2xl:items-start 2xl:gap-6">
            <div class="w-full 2xl:w-3/5 2xl:shrink-0">
                <div class="relative w-full aspect-video" data-trailer-hero-slot>
                    <div class="trailer-hero-stage" data-trailer-hero-stage wire:ignore.self>
                        <div class="relative bg-secondary w-full h-full overflow-hidden rounded-2xl" data-trailer-hero-frame wire:ignore>
                            <img class="w-full h-full object-cover" src="{{ $bannerUrl }}" @if ($bannerSrcset) srcset="{{ $bannerSrcset }}" sizes="(min-width: 1536px) 60vw, 100vw" @endif alt="{{ $title->title }}" title="{{ $title->title }}">

                            <div class="absolute inset-0"></div>
                        </div>

                        <button
                            class="hidden absolute top-0 left-0 w-full h-full rounded-xl"
                            type="button"
                            data-trailer-hero-return
                            title="{{ __('Back to the trailer') }}"
                            aria-label="{{ __('Back to the trailer') }}"
                        ></button>

                        <button
                            class="hidden absolute top-1.5 right-1.5 items-center justify-center w-7 h-7 bg-black/60 text-white rounded-full"
                            type="button"
                            data-trailer-hero-close
                            title="{{ __('Dismiss') }}"
                            aria-label="{{ __('Dismiss') }}"
                        >
                            @svg('xmark', 'fill-current', ['width' => 11])
                        </button>
                    </div>
                </div>
            </div>

            <livewire:components.featured-trailer :video="$video" />
        </div>
    </div>
@endif
