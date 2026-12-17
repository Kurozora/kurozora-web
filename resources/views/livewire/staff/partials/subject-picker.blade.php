<div
    x-data="{ isOpen: false }"
    x-on:click.outside="isOpen = false"
    x-on:keydown.escape.stop="isOpen = false"
>
    <div class="relative">
        <x-input
            id="{{ $pickerID }}"
            class="w-full disabled:text-secondary disabled:cursor-default"
            type="search"
            autocomplete="off"
            placeholder="{{ $placeholder }}"
            wire:model.live.debounce.250ms="{{ $searchModel }}"
            x-on:focus="isOpen = true"
            x-on:input="isOpen = true"
            :disabled="$isDisabled"
        />

        @if (!empty($matches) && !$isDisabled)
            <div class="absolute left-0 right-0 z-20 mt-2 pt-2 pb-2 pl-2 pr-2 bg-secondary border border-primary rounded-xl shadow-lg" x-show="isOpen">
                @foreach ($matches as $matchID => $match)
                    <button
                        type="button"
                        class="flex items-center w-full gap-3 pt-1.5 pb-1.5 pl-2 pr-2 text-sm text-left rounded-md cursor-pointer hover:bg-tertiary"
                        wire:key="{{ $pickerID }}-match-{{ $matchID }}"
                        wire:click="{{ $pickAction }}{{ $matchID }})"
                        x-on:click="isOpen = false"
                    >
                        <x-edit.thumbnail :url="$match['image']" class="w-8 h-11" />

                        <span class="flex flex-col flex-1 min-w-0">
                            <span class="break-words">{{ $match['label'] }}</span>
                            <span class="text-xs text-secondary break-words">{{ $match['detail'] }}</span>
                        </span>
                    </button>
                @endforeach
            </div>
        @endif
    </div>

    <div class="flex flex-col gap-2 h-15 mt-2 pt-2 pb-2 pl-3 pr-3 bg-tertiary rounded-lg overflow-y-auto">
        @forelse ($pickedRows as $pickedRow)
            <div class="flex items-center min-h-11 shrink-0 gap-3" wire:key="{{ $pickerID }}-picked-{{ $pickedRow['id'] }}">
                <x-edit.thumbnail :url="$pickedRow['image']" class="w-8 h-11" />

                <div class="flex flex-col flex-1 min-w-0">
                    <p class="text-sm break-words">{{ $pickedRow['label'] }}</p>
                    <p class="text-xs text-secondary break-words">{{ $pickedRow['detail'] }}</p>
                </div>

                <button type="button" class="shrink-0 text-sm text-tint cursor-pointer hover:underline" wire:click="{{ $removeAction }}">{{ __('Remove') }}</button>
            </div>
        @empty
            <p class="flex items-center justify-center h-full text-sm text-secondary text-center">{{ $emptyText }}</p>
        @endforelse
    </div>
</div>
