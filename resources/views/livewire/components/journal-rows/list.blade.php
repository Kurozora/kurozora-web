<div class="pb-6 xl:safe-area-inset">
    @island(name: 'rows')
        @php
            ['items' => $items, 'presenter' => $presenter, 'hasMorePages' => $hasMorePages] = $this->rows;
        @endphp

        @foreach ($items as $index => $item)
            @if ($item instanceof \App\Support\Journal\JournalDay)
                <h2 @class(['pl-4 pr-4 pb-2 text-xl font-bold', 'pt-6' => $this->page > 1 || $index > 0])>{{ $presenter->dayTitle($item->date) }}</h2>
            @else
                <x-journal.entry-row :entry="$item" :presenter="$presenter" :view-mode="$viewMode" />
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
