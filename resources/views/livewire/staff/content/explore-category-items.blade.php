<section>
    <h2 class="mb-3 pl-1 text-lg font-bold">{{ __('Entries') }}</h2>

    <div class="bg-secondary rounded-xl">
        <x-edit.row :label="__('Kind to Add')" for="explore-item-kind">
            <x-edit.select id="explore-item-kind" :value="$this->itemKindNames[$itemKind] ?? ''" wire:model.live="itemKind">
                @foreach ($this->itemKindNames as $kind => $kindName)
                    <option value="{{ $kind }}">{{ $kindName }}</option>
                @endforeach
            </x-edit.select>
        </x-edit.row>

        <div
            class="relative ml-4 mr-4 pt-3 pb-3 border-t border-primary"
            x-data="{ isOpen: false }"
            x-on:click.outside="isOpen = false"
            x-on:keydown.escape.stop="isOpen = false"
        >
            <x-input
                class="w-full"
                type="search"
                autocomplete="off"
                placeholder="{{ __('Search for an entry to add') }}"
                aria-label="{{ __('Search for an entry to add') }}"
                wire:model.live.debounce.250ms="itemSearch"
                x-on:focus="isOpen = true"
                x-on:input="isOpen = true"
            />

            @if (!empty($this->itemMatches))
                <div class="absolute left-0 right-0 z-20 mt-2 pt-2 pb-2 pl-2 pr-2 bg-secondary border border-primary rounded-xl shadow-lg" x-show="isOpen">
                    @foreach ($this->itemMatches as $matchID => $match)
                        <button
                            type="button"
                            class="flex items-center w-full gap-3 pt-1.5 pb-1.5 pl-2 pr-2 text-sm text-left rounded-md cursor-pointer hover:bg-tertiary"
                            wire:key="explore-item-match-{{ $matchID }}"
                            wire:click="addItem({{ $matchID }})"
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

        <div class="h-96 ml-4 mr-4 pt-2 pb-2 border-t border-primary overflow-y-auto">
            @if (empty($items))
                <p class="flex items-center justify-center h-full text-sm text-secondary text-center">{{ __('No entries yet.') }}</p>
            @else
                <ol class="flex flex-col" wire:sort="sortItems">
                    @foreach ($items as $item)
                        @php
                            $itemRow = $this->itemRows[$item['type'] . ':' . $item['modelID']] ?? ['label' => __('Missing entry'), 'detail' => \App\Support\StaffSubjectSearch::kindName($item['type']), 'image' => asset('images/placeholders/empty.webp')];
                        @endphp

                        <li class="flex items-center min-h-14 gap-3 pt-1.5 pb-1.5 bg-secondary cursor-grab" wire:key="explore-item-{{ $item['key'] }}" wire:sort:item="{{ $item['key'] }}">
                            <span class="shrink-0 text-secondary">
                                @svg('line_3_horizontal', 'fill-current', ['width' => 14])
                            </span>

                            <x-edit.thumbnail :url="$itemRow['image']" class="w-8 h-11" />

                            <div class="flex flex-col flex-1 min-w-0">
                                <p class="text-sm break-words">{{ $itemRow['label'] }}</p>
                                <p class="text-xs text-secondary break-words">{{ $itemRow['detail'] }}</p>
                            </div>

                            <span class="shrink-0 w-14 text-right" wire:sort:ignore>
                                @if ($item['id'] === null || $this->canRemoveItems)
                                    <button type="button" class="text-sm text-tint cursor-pointer hover:underline" wire:click="removeItem('{{ $item['key'] }}')">{{ __('Remove') }}</button>
                                @endif
                            </span>
                        </li>
                    @endforeach
                </ol>
            @endif
        </div>
    </div>

    <p class="mt-2 pl-1 text-xs text-secondary">{{ __('Drag entries to change their order.') }}</p>
</section>
