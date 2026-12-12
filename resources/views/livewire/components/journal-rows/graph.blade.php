<section class="pb-6 xl:safe-area-inset">
    @island(name: 'rows')
        @php
            ['items' => $items, 'presenter' => $presenter, 'hasMorePages' => $hasMorePages] = $this->rows;
            $arrangement = $this->arrangement;
        @endphp

        @foreach ($items as $index)
            @php
                $row = $arrangement->graphRows[$index];
                $segments = $arrangement->laneSegments($index);
            @endphp

            @if ($row instanceof \App\Support\Journal\JournalDay)
                <div class="flex pl-4">
                    <x-journal.lanes :segments="$segments" :lane-count="$arrangement->laneCount" />

                    <h2 class="pl-2 pr-4 pt-4 pb-2 text-xl font-bold">{{ $presenter->dayTitle($row->date) }}</h2>
                </div>
            @else
                @php
                    $anime = $presenter->anime($row->animeID);
                    $badges = $presenter->badges($row);
                    $firstViewing = $row->viewings[0];
                    $detail = $firstViewing->hasTime() ? $presenter->time($firstViewing) . ' · ' . $presenter->entryDetail($row) : $presenter->entryDetail($row);
                    $episodesID = 'journal-' . $row->key();
                @endphp

                <div>
                    <div class="flex pl-4 cursor-pointer hover:bg-tertiary" data-journal-row>
                        <x-journal.lanes :segments="$segments" :lane-count="$arrangement->laneCount" :node="$arrangement->node($index)" />

                        <div class="flex flex-1 items-center gap-3 min-w-0 pl-2 pr-4 pt-2 pb-2">
                            <a class="shrink-0" @if ($anime) href="{{ route('anime.details', $anime) }}" wire:navigate @endif>
                                <x-journal.poster :anime="$anime" />
                            </a>

                            <button
                                class="flex flex-col flex-1 self-stretch justify-center gap-1 min-w-0 text-left"
                                type="button"
                                aria-expanded="false"
                                aria-controls="{{ $episodesID }}"
                                data-journal-toggle="{{ route('journal.episodes', ['view' => 'graph', 'entry' => $row->key()], false) }}"
                            >
                                <span class="font-semibold line-clamp-2">{{ $anime?->title }}</span>

                                <span class="text-sm text-secondary">{{ $detail }}</span>

                                @if (!empty($badges))
                                    <span class="flex flex-wrap items-center gap-2 mt-1">
                                        @foreach ($badges as $badge)
                                            <span class="pl-2 pr-2 text-xs font-bold rounded-full bg-tertiary">{{ $badge }}</span>
                                        @endforeach
                                    </span>
                                @endif
                            </button>
                        </div>
                    </div>

                    <div id="{{ $episodesID }}" hidden></div>
                </div>
            @endif
        @endforeach

        @if ($hasMorePages)
            <div wire:intersect.once.margin.50%.0px="loadMore" wire:island.append="rows"></div>
        @endif
    @endisland

    <div class="flex justify-center">
        <x-spinner class="pt-4 pb-4" wire:target="loadMore" />
    </div>
</section>
