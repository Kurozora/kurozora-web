<div class="xl:safe-area-inset">
    <div class="flex flex-col gap-4 pl-4 pr-4">
        <div class="flex flex-wrap items-center gap-4">
            <x-search-field class="flex-1 min-w-64" model="search" :placeholder="$this->canSeeEmail ? __('Search by name, handle or email') : __('Search by name or handle')" />

            @if ($this->canSeeEmail)
                <x-checkbox wire:model.live="isUnconfirmedOnly">{{ __('Unconfirmed email only') }}</x-checkbox>
            @endif
        </div>

        <x-staff.table :columns="$this->columns" :rows="$rows" :empty-text="__('No accounts match.')" />

        {{ $this->users->links() }}
    </div>
</div>
