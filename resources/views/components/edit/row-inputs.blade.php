@props(['key', 'draftSlot', 'inputs', 'draft' => [], 'labels' => [], 'matches' => []])

<div class="flex flex-wrap items-start gap-3 text-sm">
    @foreach ($inputs as $column => $input)
        <div @class(['flex flex-col gap-1 min-w-0', 'grow basis-56' => in_array($input['kind'], ['search', 'text'], true), 'shrink-0' => in_array($input['kind'], ['select', 'date'], true), 'basis-20' => $input['kind'] === 'number', 'self-end' => $input['kind'] === 'checkbox']) wire:key="{{ $key }}-{{ $draftSlot }}-input-{{ $column }}">
            @if ($input['kind'] !== 'checkbox')
                <label class="text-xs text-secondary" for="edit-{{ $key }}-{{ $draftSlot }}-{{ $column }}">{{ $input['label'] }}</label>
            @endif

            @switch ($input['kind'])
                @case ('search')
                    @if (isset($labels[$column]))
                        <span class="inline-flex items-center self-start gap-2 h-10 pl-1 pr-2 bg-tertiary rounded-md">
                            <x-edit.thumbnail :url="$labels[$column]['image'] ?? null" :music-id="$labels[$column]['musicID'] ?? null" :shape="($input['isRound'] ?? false) ? 'small-circle' : null" class="h-8 {{ ($input['isSquare'] ?? $input['isRound'] ?? false) ? 'w-8' : 'w-6' }}" />
                            {{ $labels[$column]['label'] }}

                            <button type="button" class="text-secondary cursor-pointer hover:text-primary" wire:click="clearRowPick('{{ $key }}', '{{ $draftSlot }}', '{{ $column }}')" title="{{ __('Remove') }}" aria-label="{{ __('Remove') }}">
                                @svg('xmark', 'fill-current', ['width' => 9])
                            </button>
                        </span>
                    @else
                        <div class="group/search relative">
                            <x-edit.input id="edit-{{ $key }}-{{ $draftSlot }}-{{ $column }}" align="left" class="h-10" autocomplete="off" placeholder="{{ $input['label'] }}" wire:model.live.debounce.250ms="rowSearches.{{ $key }}.{{ $draftSlot }}.{{ $column }}" />

                            @if (!empty($matches[$column]))
                                <div class="hidden absolute left-0 right-0 z-20 mt-2 pt-2 pb-2 pl-2 pr-2 bg-secondary border border-primary rounded-xl shadow-lg focus:outline-none group-focus-within/search:block sm:right-auto sm:w-96" tabindex="-1">
                                    @foreach ($matches[$column] as $matchValue => $match)
                                        <button type="button" class="flex items-center gap-3 w-full pt-1.5 pb-1.5 pl-2 pr-2 text-left rounded-md cursor-pointer hover:bg-tertiary" wire:key="{{ $key }}-{{ $draftSlot }}-{{ $column }}-match-{{ md5($matchValue) }}" wire:click="pickRowMatch('{{ $key }}', '{{ $draftSlot }}', '{{ $column }}', {{ \Illuminate\Support\Js::from((string) $matchValue) }})">
                                            <x-edit.thumbnail :url="$match['image']" :music-id="$match['musicID'] ?? null" :shape="($input['isRound'] ?? false) ? 'circle' : null" class="h-11 {{ ($input['isSquare'] ?? $input['isRound'] ?? false) ? 'w-11' : 'w-8' }}" />

                                            <span class="flex flex-col min-w-0">
                                                <span class="break-words">{{ $match['label'] }}</span>

                                                @if (filled($match['detail']))
                                                    <span class="text-xs text-secondary break-words">{{ $match['detail'] }}</span>
                                                @endif
                                            </span>
                                        </button>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @endif
                    @break

                @case ('select')
                    <div class="flex items-center h-10">
                        <x-edit.select id="edit-{{ $key }}-{{ $draftSlot }}-{{ $column }}" :is-stacked="true" :value="$input['options'][$draft[$column] ?? ''] ?? __('Choose')" wire:model.live="rowDrafts.{{ $key }}.{{ $draftSlot }}.{{ $column }}">
                            <option value="">{{ __('Choose') }}</option>

                            @foreach ($input['options'] as $optionValue => $optionName)
                                <option value="{{ $optionValue }}">{{ $optionName }}</option>
                            @endforeach
                        </x-edit.select>
                    </div>
                    @break

                @case ('checkbox')
                    <label class="flex items-center gap-2 h-10 cursor-pointer" for="edit-{{ $key }}-{{ $draftSlot }}-{{ $column }}">
                        <input id="edit-{{ $key }}-{{ $draftSlot }}-{{ $column }}" type="checkbox" class="form-checkbox shrink-0 w-4 h-4 text-tint rounded-sm shadow-xs cursor-pointer focus:border-tint focus:ring-tint" wire:model="rowDrafts.{{ $key }}.{{ $draftSlot }}.{{ $column }}">
                        {{ $input['label'] }}
                    </label>
                    @break

                @default
                    <x-edit.input id="edit-{{ $key }}-{{ $draftSlot }}-{{ $column }}" align="left" class="h-10" :type="match ($input['kind']) { 'number' => 'number', 'date' => 'date', default => 'text' }" :inputmode="$input['kind'] === 'number' ? 'numeric' : null" :placeholder="$input['kind'] === 'date' ? null : $input['label']" wire:model="rowDrafts.{{ $key }}.{{ $draftSlot }}.{{ $column }}" wire:keydown.enter.prevent="{{ $draftSlot === 'add' ? 'addRow' : 'saveRowEdit' }}('{{ $key }}')" />
            @endswitch
        </div>
    @endforeach

    {{ $actions ?? '' }}
</div>
