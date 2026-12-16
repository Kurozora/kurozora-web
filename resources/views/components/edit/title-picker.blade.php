@props(['id', 'matches' => [], 'picked', 'limit' => 1, 'isDisabled' => false, 'placeholder', 'emptyText', 'toggleAction', 'removeAction', 'model' => 'search'])

@php
    $pickedIDs = $picked->modelKeys();
    $isFull = count($pickedIDs) >= $limit;
@endphp

<div
    x-data="{ isOpen: false }"
    x-on:click.outside="isOpen = false"
    x-on:keydown.escape.stop="isOpen = false"
>
    <div class="relative">
        <x-input
            id="{{ $id }}"
            class="w-full disabled:text-secondary disabled:cursor-default"
            type="search"
            autocomplete="off"
            placeholder="{{ $placeholder }}"
            wire:model.live.debounce.250ms="{{ $model }}"
            x-on:focus="isOpen = true"
            x-on:input="isOpen = true"
            :disabled="$isDisabled"
        />

        @if (!empty($matches) && !$isDisabled)
            <div class="absolute left-0 right-0 z-20 mt-2 pt-2 pb-2 pl-2 pr-2 bg-secondary border border-primary rounded-xl shadow-lg" x-show="isOpen">
                @foreach ($matches as $matchID => $match)
                    @php
                        $isPicked = in_array($matchID, $pickedIDs, true);
                    @endphp

                    <button
                        type="button"
                        class="flex items-center w-full gap-3 pt-1.5 pb-1.5 pl-2 pr-2 text-sm text-left rounded-md cursor-pointer hover:bg-tertiary disabled:text-secondary disabled:cursor-default disabled:hover:bg-transparent"
                        aria-pressed="{{ $isPicked ? 'true' : 'false' }}"
                        wire:key="{{ $id }}-match-{{ $matchID }}"
                        wire:click="{{ $toggleAction }}({{ $matchID }})"
                        @if ($limit === 1) x-on:click="isOpen = false" @endif
                        @disabled($limit > 1 && $isFull && !$isPicked)
                    >
                        <x-edit.thumbnail :url="$match['image']" class="w-8 h-11" />

                        <span class="flex flex-col flex-1 min-w-0">
                            <span class="break-words">{{ $match['label'] }}</span>
                            <span class="text-xs text-secondary break-words">{{ $match['detail'] }}</span>
                        </span>

                        <span class="flex items-center justify-center w-5 h-5 shrink-0 text-tint">
                            @if ($isPicked)
                                @svg('checkmark', 'fill-current', ['width' => 14])
                            @endif
                        </span>
                    </button>
                @endforeach
            </div>
        @endif
    </div>

    <div @class(['flex flex-col gap-2 mt-2 pt-2 pb-2 pl-3 pr-3 bg-secondary rounded-lg overflow-y-auto', 'h-15' => $limit === 1, 'h-41' => $limit > 1])>
        @if ($isDisabled || $picked->isEmpty())
            <p class="flex items-center justify-center h-full text-sm text-secondary text-center">{{ $emptyText }}</p>
        @else
            @foreach ($picked as $title)
                @php
                    $pickedRow = \App\Support\EntryPresentation::pickerRow($title);
                @endphp

                <div class="flex items-center min-h-11 shrink-0 gap-3" wire:key="{{ $id }}-picked-{{ $title->getKey() }}">
                    <x-edit.thumbnail :url="$pickedRow['image']" class="w-8 h-11" />

                    <div class="flex flex-col flex-1 min-w-0">
                        <p class="text-sm break-words">{{ $pickedRow['label'] }}</p>
                        <p class="text-xs text-secondary break-words">{{ $pickedRow['detail'] }}</p>
                    </div>

                    <button type="button" class="shrink-0 text-sm text-tint cursor-pointer hover:underline" wire:click="{{ $removeAction }}({{ $title->getKey() }})">{{ __('Remove') }}</button>
                </div>
            @endforeach
        @endif
    </div>
</div>
