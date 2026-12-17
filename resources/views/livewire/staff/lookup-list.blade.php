<div class="flex flex-col gap-4 pl-4 pr-4 xl:safe-area-inset">
    <div class="flex items-center gap-4">
        <x-input class="flex-1 min-w-0" type="search" autocomplete="off" placeholder="{{ __('Search by name') }}" aria-label="{{ __('Search by name') }}" wire:model.live.debounce.300ms="search" />

        <x-simple-link class="shrink-0 text-sm" href="{{ $this->newURL }}" wire:navigate>{{ __('Add') }}</x-simple-link>
    </div>

    <div class="flex flex-col bg-secondary rounded-xl overflow-hidden">
        @forelse ($this->lookups as $lookup)
            @if (!$loop->first)
                <x-settings.separator />
            @endif

            <a class="flex items-center gap-3 min-h-11 pt-2 pb-2 pl-4 pr-4 hover:bg-tertiary" href="{{ $editURLOf($lookup) }}" wire:key="lookup-{{ $lookup->getKey() }}" wire:navigate>
                <span class="flex-1 min-w-0 break-words">{{ $nameOf($lookup) }}</span>

                <span class="shrink-0 text-secondary">
                    @svg('chevron_forward', 'fill-current', ['width' => 12])
                </span>
            </a>
        @empty
            <p class="pt-3 pb-3 pl-4 pr-4 text-sm text-secondary">{{ trim($search) === '' ? __('Nothing here yet.') : __('Nothing matches the search.') }}</p>
        @endforelse
    </div>

    {{ $this->lookups->links() }}
</div>
