<div class="pb-6 xl:safe-area-inset">
    @island(name: 'rows')
        @php
            ['items' => $items, 'mangas' => $mangas, 'hasMorePages' => $hasMorePages] = $this->rows;
        @endphp

        @foreach ($items as $index => $item)
            @if (isset($item['day']))
                <h2 @class(['pl-4 pr-4 pb-2 text-xl font-bold', 'pt-6' => $this->page > 1 || $index > 0])>{{ \App\Support\Journal\JournalPresenter::dayTitle($item['day']) }}</h2>
            @else
                @php
                    $entry = $item['entry'];
                    $manga = $mangas->get($entry['mangaID']);
                @endphp

                <div class="pb-4">
                    <a class="flex items-center gap-3 min-w-0 pl-4 pr-4" @if ($manga) href="{{ route('manga.details', $manga) }}" wire:navigate @endif>
                        <x-journal.poster :anime="$manga" />

                        <span class="flex flex-col flex-1 gap-1 min-w-0">
                            <span class="font-semibold line-clamp-2">{{ $manga?->title }}</span>

                            <span class="text-sm text-secondary">{{ \App\Support\Journal\JournalReading::detail($entry) }}</span>

                            @if ($entry['isFinished'])
                                <span class="flex flex-wrap items-center gap-2 mt-1">
                                    <span class="pl-2 pr-2 text-xs font-bold rounded-full bg-tertiary">{{ __('Finished') }}</span>
                                </span>
                            @endif
                        </span>
                    </a>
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
</div>
