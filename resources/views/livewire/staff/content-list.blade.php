<div class="flex flex-col gap-4 pl-4 pr-4 xl:safe-area-inset">
    <div class="flex items-center gap-4">
        <x-input class="flex-1 min-w-0" type="search" autocomplete="off" placeholder="{{ __('Search') }}" aria-label="{{ __('Search') }}" wire:model.live.debounce.300ms="search" />

        <x-simple-link class="shrink-0 text-sm" href="{{ route('staff.content.create', $kind) }}" wire:navigate>{{ __('Add') }}</x-simple-link>
    </div>

    <div class="flex flex-col bg-secondary rounded-xl overflow-hidden" @if ($this->isSortable) wire:sort="sortRecords" @endif>
        @forelse ($this->records as $record)
            @php
                $row = $rowOf($record);
            @endphp

            <div class="[&+&]:border-t [&+&]:border-primary" wire:key="content-{{ $record->getKey() }}" @if ($this->isSortable) wire:sort:item="{{ $record->getKey() }}" @endif>
                <a class="flex items-center gap-3 min-h-11 pt-2 pb-2 pl-4 pr-4 hover:bg-tertiary" href="{{ route('staff.content.edit', [$kind, $record->getKey()]) }}" wire:navigate>
                    @if ($this->isSortable)
                        <span class="shrink-0 text-secondary cursor-grab">
                            @svg('line_3_horizontal', 'fill-current', ['width' => 14])
                        </span>
                    @endif

                    <span class="flex flex-col flex-1 min-w-0">
                        <span class="break-words">{{ $row['label'] }}</span>

                        @if (filled($row['detail']))
                            <span class="text-xs text-secondary break-words">{{ $row['detail'] }}</span>
                        @endif
                    </span>

                    <span class="shrink-0 text-secondary">
                        @svg('chevron_forward', 'fill-current', ['width' => 12])
                    </span>
                </a>
            </div>
        @empty
            <p class="pt-3 pb-3 pl-4 pr-4 text-sm text-secondary">{{ trim($search) === '' ? __('Nothing here yet.') : __('Nothing matches the search.') }}</p>
        @endforelse
    </div>

    @if ($this->isSortable)
        <p class="pl-1 text-xs text-secondary">{{ __('Drag categories to change the order of the explore page.') }}</p>
    @else
        {{ $this->records->links() }}
    @endif
</div>
