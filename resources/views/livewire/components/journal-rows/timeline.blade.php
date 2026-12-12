@php
    $fadeMask = 'mask-image: linear-gradient(to right, transparent 0, #000 24px, #000 calc(100% - 24px), transparent 100%); -webkit-mask-image: linear-gradient(to right, transparent 0, #000 24px, #000 calc(100% - 24px), transparent 100%);';
@endphp

<section class="pb-6 xl:safe-area-inset">
    <div class="flex flex-wrap items-center gap-4 pl-4 pr-4 pb-4 text-xs text-secondary" aria-hidden="true">
        <span class="flex items-center gap-1">
            <span class="rounded-full" style="width: 9px; height: 9px; background-color: var(--primary-text-color); border: 2px solid var(--tint-color);"></span>
            {{ __('Watched') }}
        </span>

        <span class="flex items-center gap-1">
            <span class="rounded-full" style="width: 10px; height: 10px; border: 2px solid var(--tint-color);"></span>
            {{ __('Rewatched') }}
        </span>

        <span class="flex items-center gap-1">
            <span class="rounded-full" style="width: 18px; height: 6px; background-color: var(--tint-color);"></span>
            {{ __('Started to finished') }}
        </span>
    </div>

    <div class="flex pl-4">
        <div class="shrink-0" style="width: clamp(80px, 24%, 240px);" data-journal-timeline-labels>
            @island(name: 'rows')
                @php
                    ['entries' => $entries, 'presenter' => $presenter, 'hasMorePages' => $hasMorePages] = $this->rows;
                @endphp

                @foreach ($entries as $entry)
                    @php
                        $anime = $presenter->anime($entry->animeID);
                        $episodesID = 'journal-' . $entry->key();
                    @endphp

                    <div class="flex items-center gap-3" style="height: 136px;">
                        <a class="shrink-0" @if ($anime) href="{{ route('anime.details', $anime) }}" wire:navigate @endif>
                            <x-journal.poster :anime="$anime" />
                        </a>

                        <button
                            class="hidden md:block self-stretch min-w-0 text-sm font-semibold text-left"
                            type="button"
                            aria-expanded="false"
                            aria-controls="{{ $episodesID }}-labels {{ $episodesID }}-chart"
                            data-journal-toggle="{{ route('journal.episodes', ['view' => 'timeline', 'entry' => $entry->key()], false) }}"
                        >
                            <span class="line-clamp-2">{{ $anime?->title }}</span>
                        </button>
                    </div>

                    <div id="{{ $episodesID }}-labels" hidden></div>
                @endforeach

                @if ($hasMorePages)
                    <div wire:intersect.once.margin.50%.0px="loadMore" wire:island.append="rows"></div>
                @endif
            @endisland
        </div>

        <div class="flex-1 min-w-0 ml-2 overflow-x-auto" style="{{ $fadeMask }}" data-journal-timeline>
            <div class="relative" style="width: max(100%, {{ $this->scale->dayCount() * 4 }}px);">
                <div class="absolute top-0 left-0 w-full h-full pointer-events-none">
                    <x-journal.timeline-gridlines :scale="$this->scale" :now="$this->arrangement->now" />
                </div>

                @island(name: 'rows')
                    @php
                        ['items' => $items, 'entries' => $entries, 'presenter' => $presenter] = $this->rows;
                        $arrangement = $this->arrangement;
                        $scale = $this->scale;
                        $locale = app()->getLocale();
                        $dateFormat = fn (int $timestamp) => $arrangement->date($timestamp)->locale($locale)->isoFormat('ll');
                    @endphp

                    @foreach ($items as $index => $row)
                        @php
                            $entry = $entries[$index];
                            $series = $row['series'];
                            $title = $presenter->anime($entry->animeID)?->title;
                            $color = \App\Support\Journal\JournalPresenter::laneColor($series->colorIndex);
                            $startX = $scale->x($series->startTimestamp);
                            $endX = $scale->x($series->endTimestamp ?? $arrangement->now);
                            $episodesID = 'journal-' . $entry->key();
                            $lastRewatch = empty($row['rewatchTimestamps']) ? null : max($row['rewatchTimestamps']);
                            $dates = $series->endTimestamp !== null && gmdate('Y-m-d', $series->endTimestamp) !== gmdate('Y-m-d', $series->startTimestamp)
                                ? __(':x to :y', ['x' => $dateFormat($series->startTimestamp), 'y' => $dateFormat($series->endTimestamp)])
                                : $dateFormat($series->startTimestamp);
                            $caption = $dates . ' · ' . $presenter->episodeCount($series->firstWatchEpisodeCount);
                        @endphp

                        <button
                            class="relative block w-full text-left"
                            style="height: 136px;"
                            type="button"
                            title="{{ $title }}"
                            aria-label="{{ $title }}, {{ $caption }}"
                            aria-expanded="false"
                            aria-controls="{{ $episodesID }}-labels {{ $episodesID }}-chart"
                            data-journal-toggle="{{ route('journal.episodes', ['view' => 'timeline', 'entry' => $entry->key()], false) }}"
                        >
                            <span class="absolute text-xs text-secondary whitespace-nowrap" style="left: {{ $startX }}; top: calc(50% - 26px);">{{ $caption }}</span>

                            <span class="absolute rounded-full" style="left: {{ $startX }}; width: max(6px, calc({{ $endX }} - {{ $startX }})); top: calc(50% - 3px); height: 6px; background-color: {{ $color }};" data-journal-mark></span>

                            @if ($lastRewatch !== null && $series->endTimestamp !== null && $lastRewatch > $series->endTimestamp)
                                <span class="absolute" style="left: {{ $endX }}; width: calc({{ $scale->x($lastRewatch) }} - {{ $endX }}); top: calc(50% - 1px); border-top: 2px dashed {{ $color }};"></span>
                            @endif

                            @foreach ($row['watchTimestamps'] as $timestamp)
                                <span class="absolute rounded-full" style="left: calc({{ $scale->x($timestamp) }} - 4.5px); top: calc(50% - 4.5px); width: 9px; height: 9px; background-color: var(--primary-text-color); border: 2px solid {{ $color }};" data-journal-mark></span>
                            @endforeach

                            @foreach ($row['rewatchTimestamps'] as $timestamp)
                                <span class="absolute rounded-full" style="left: calc({{ $scale->x($timestamp) }} - 5px); top: calc(50% - 5px); width: 10px; height: 10px; background-color: var(--bg-primary-color); border: 2px solid {{ $color }};" data-journal-mark></span>
                            @endforeach
                        </button>

                        <div id="{{ $episodesID }}-chart" hidden></div>
                    @endforeach
                @endisland
            </div>
        </div>
    </div>

    <div class="flex justify-center">
        <x-spinner class="pt-4 pb-4" wire:target="loadMore" />
    </div>
</section>
