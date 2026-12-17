<div class="xl:safe-area-inset">
    <div class="flex flex-col gap-4 pl-4 pr-4">
        <div class="flex items-center gap-4">
            <x-search-field class="flex-1 min-w-0" model="search" :placeholder="__('Search')" />

            <x-simple-link class="shrink-0 text-sm" href="{{ route('staff.content.create', $kind) }}" wire:navigate>{{ __('Add') }}</x-simple-link>
        </div>

        <x-staff.table :columns="$this->columns" :widths="$this->widths" :rows="$rows" :sort-method="$this->isSortable ? 'sortRecords' : null" :empty-text="trim($search) === '' ? __('Nothing here yet.') : __('Nothing matches the search.')" />

        @if ($this->isSortable)
            <p class="pl-1 text-xs text-secondary">{{ __('Drag a category by its handle to change the order of the explore page.') }}</p>
        @else
            {{ $this->records->links() }}
        @endif
    </div>
</div>
