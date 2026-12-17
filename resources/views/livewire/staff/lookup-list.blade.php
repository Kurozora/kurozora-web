<div class="xl:safe-area-inset">
    <div class="flex flex-col gap-4 pl-4 pr-4">
        <div class="flex items-center gap-4">
            <x-search-field class="flex-1 min-w-0" model="search" :placeholder="__('Search by name')" />

            <x-simple-link class="shrink-0 text-sm" href="{{ $this->newURL }}" wire:navigate>{{ __('Add') }}</x-simple-link>
        </div>

        <x-staff.table :columns="$this->columns" :rows="$rows" :empty-text="trim($search) === '' ? __('Nothing here yet.') : __('Nothing matches the search.')" />

        {{ $this->lookups->links() }}
    </div>
</div>
