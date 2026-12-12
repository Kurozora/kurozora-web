@props(['entry', 'presenter', 'viewMode' => 'list'])

@php
    $anime = $presenter->anime($entry->animeID);
    $rating = $presenter->rating($entry->animeID);
    $isFavorited = $presenter->isFavorited($entry->animeID);
    $hasReview = $presenter->hasReview($entry->animeID);
    $badges = $presenter->badges($entry);
    $episodesID = 'journal-' . $entry->key();
@endphp

<div {{ $attributes->merge(['class' => 'pb-4']) }}>
    <div class="flex">
        <a class="flex flex-1 items-center gap-3 min-w-0 pl-4" @if ($anime) href="{{ route('anime.details', $anime) }}" wire:navigate @endif>
            <x-journal.poster :anime="$anime" />

            <span class="flex flex-col flex-1 gap-1 min-w-0">
                <span class="font-semibold line-clamp-2">{{ $anime?->title }}</span>

                <span class="text-sm text-secondary">{{ $presenter->entryDetail($entry) }}</span>

                @if ($rating || $isFavorited || $hasReview || !empty($badges))
                    <span class="flex flex-wrap items-center gap-2 mt-1">
                        @if ($rating)
                            <x-star-rating-display :rating="$rating" star-size="sm" title="{{ __(':x out of 5 stars', ['x' => $rating]) }}" />
                        @endif

                        @if ($isFavorited)
                            <span class="text-tint" title="{{ __('Favorite') }}">@svg('heart_fill', 'fill-current', ['width' => '14', 'aria-label' => __('Favorite')])</span>
                        @endif

                        @if ($hasReview)
                            <span class="text-secondary" title="{{ __('Review') }}">@svg('text_alignleft', 'fill-current', ['width' => '14', 'aria-label' => __('Review')])</span>
                        @endif

                        @foreach ($badges as $badge)
                            <span class="pl-2 pr-2 text-xs font-bold rounded-full bg-tertiary">{{ $badge }}</span>
                        @endforeach
                    </span>
                @endif
            </span>
        </a>

        <button
            class="flex items-center shrink-0 pl-4 pr-4 text-secondary hover:text-primary"
            type="button"
            title="{{ __('Episodes') }}"
            aria-label="{{ __('Episodes') }}"
            aria-expanded="false"
            aria-controls="{{ $episodesID }}"
            data-journal-toggle="{{ route('journal.episodes', ['view' => $viewMode, 'entry' => $entry->key()], false) }}"
        >
            @svg('chevron_down_stroke', 'stroke-current transition duration-150 ease-in-out', ['fill' => 'none', 'width' => 24, 'stroke-width' => '2', 'aria-hidden' => 'true'])
        </button>
    </div>

    <div id="{{ $episodesID }}" class="pt-2" hidden></div>
</div>
