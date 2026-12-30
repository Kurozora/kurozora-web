@props(['episode', 'rank', 'isRanked' => false, 'isRow' => true, 'showsEpisodeRange' => false])

@php
    $class = $isRow ? 'lockup-wide' : 'lockup-wide-grid';
    $title = $episode->title;
    $animeTitle = $episode->anime->title;
    $seasonUrl = route('seasons.episodes', $episode->season);
    $bannerMedia = $episode->getFirstMedia(\App\Enums\MediaCollection::Banner);
    $bannerFullUrl = $bannerMedia === null
        ? $episode->getFirstMediaFullUrl(\App\Enums\MediaCollection::Banner())
        : ($bannerMedia->getFullUrl() ?: null);
    $bannerSrcset = $bannerMedia?->srcset($bannerFullUrl);
@endphp

<div {{ $attributes->merge(['class' => $class . ' group/lockup']) }} data-episode-lockup>
    <div class="flex flex-nowrap" data-episode-lockup-image>
        <picture
            class="relative w-full aspect-video rounded-lg overflow-hidden"
            style="{{ $bannerMedia?->cssColorDeclarations('background-color', 'background_color') ?? 'background-color: var(--bg-secondary-color);' }}"
        >
            <img class="w-full h-full object-cover lazyload" data-sizes="auto" data-src="{{ $bannerFullUrl ?? asset('images/placeholders/episode_banner.webp') }}" @if ($bannerSrcset) data-srcset="{{ $bannerSrcset }}" @endif alt="{{ $title }} Banner" title="{{ $title }}">

            <div class="absolute top-0 left-0 h-full w-full border border-solid border-black/20 rounded-lg"></div>
        </picture>
    </div>

    <x-catalog-link class="absolute bottom-0 w-full h-full" :model="$episode"></x-catalog-link>

    <div class="absolute top-0 left-0 w-full aspect-video pointer-events-none" data-episode-lockup-menu>
        <div class="absolute bottom-2 right-2">
            <button
                type="button"
                title="{{ __('More') }}"
                aria-label="{{ __('More') }}"
                aria-haspopup="menu"
                aria-expanded="false"
                class="inline-flex items-center pt-2 pr-2 pb-2 pl-2 bg-blur backdrop-blur-sm border border-transparent rounded-full shadow-md opacity-0 pointer-events-none hover:bg-tint-800 hover:btn-text-tinted active:bg-tint active:btn-text-tinted focus:outline-hidden focus-visible:opacity-100 focus-visible:pointer-events-auto focus-visible:ring-2 focus-visible:ring-tint aria-expanded:opacity-100 aria-expanded:pointer-events-auto [@media(hover:hover)]:group-hover/lockup:opacity-100 [@media(hover:hover)]:group-hover/lockup:pointer-events-auto transition ease-in-out duration-150"
                x-data
                x-on:click="$dispatch('episode-menu-requested', { trigger: $el })"
            >
                @svg('ellipsis', 'fill-current', ['width' => '18'])
            </button>
        </div>
    </div>

    <div class="relative flex grow mt-2" data-episode-lockup-text>
        <div class="flex flex-col w-full gap-2 justify-between">
            <div>
                <div>
                    @if ($isRanked)
                        <p class="text-sm leading-tight font-semibold" title="{{ __('Ranked #:x', ['x' => $rank]) }}">{{ __('#:x', ['x' => $rank]) }}</p>
                    @endif

                    @if ($episode->number != $episode->number_total)
                        <a class="text-xs line-clamp-2" href="{{ $seasonUrl }}" wire:navigate>{{ __('S:x · E:y (E:z)', ['x' => $episode->season->number, 'y' => $episode->number, 'z' => $episode->number_total]) }}</a>
                    @else
                        <a class="text-xs line-clamp-2" href="{{ $seasonUrl }}" wire:navigate>{{ __('S:x · E:y', ['x' => $episode->season->number, 'y' => $episode->number]) }}</a>
                    @endif

                    <x-catalog-link class="line-clamp-2" :title="$title" :model="$episode">{{ $title }}</x-catalog-link>
                </div>

                <div class="mt-1">
                    <a class="text-xs text-tint font-semibold line-clamp-2" title="{{ $animeTitle }}" href="{{ route('anime.details', $episode->anime) }}" wire:navigate>{{ $animeTitle }}</a>

                    <p class="text-xs line-clamp-2" data-episode-lockup-details title="{{ $episode->started_at?->format('F d, Y H:i:s') }}">{{ __(':x views', ['x' => number_format($episode->view_count)]) . ' · ' . $episode->started_at?->toFormattedDateString() }}</p>
                </div>
            </div>

            <x-episode-watch-button :episode="$episode" :shows-episode-range="$showsEpisodeRange" />
        </div>
    </div>
</div>
