<div data-unsaved-changes="{{ $this->changeCount > 0 ? 'true' : 'false' }}">
    <div class="xl:safe-area-inset">
        <div class="flex flex-col gap-8 pl-4 pr-4">
            @foreach ($this->sections() as $sectionKey => $section)
                <section wire:key="record-section-{{ $sectionKey }}">
                    <h2 class="mb-3 pl-1 text-lg font-bold">{{ $section['name'] }}</h2>

                    <div class="bg-secondary rounded-xl">
                        @foreach ($section['fields'] as $key => $field)
                            @php
                                $isStacked = in_array($field['type'], ['textarea', 'json', 'subject'], true) || ($field['isStacked'] ?? false);
                            @endphp

                            <x-edit.row :field="$key" :for="'record-' . $key" :label="$field['name']" :help="$field['help'] ?? null" :is-changed="in_array($key, $this->changedKeys, true)" :is-stacked="$isStacked" :has-wide-control="$field['type'] === 'datetime'" wire:key="record-field-{{ $key }}">
                                @switch ($field['type'])
                                    @case ('textarea')
                                    @case ('json')
                                        <textarea id="record-{{ $key }}" @class(['w-full min-h-24 p-0 bg-transparent border-0 text-primary leading-relaxed shadow-none resize-y focus:ring-0 focus:outline-none placeholder:text-secondary', 'font-mono text-sm' => $field['type'] === 'json']) rows="{{ $field['type'] === 'json' ? 4 : 5 }}" placeholder="{{ $field['placeholder'] ?? '' }}" spellcheck="{{ $field['type'] === 'json' ? 'false' : 'true' }}" wire:model.blur="values.{{ $key }}"></textarea>
                                        @break
                                    @case ('select')
                                        <x-edit.select id="record-{{ $key }}" :value="$field['options'][$values[$key]] ?? __('None')" wire:model.live="values.{{ $key }}">
                                            @if (!($field['isRequired'] ?? false))
                                                <option value="">{{ __('None') }}</option>
                                            @endif

                                            @foreach ($field['options'] as $optionValue => $optionName)
                                                <option value="{{ $optionValue }}">{{ $optionName }}</option>
                                            @endforeach
                                        </x-edit.select>
                                        @break
                                    @case ('toggle')
                                        <input id="record-{{ $key }}" type="checkbox" class="form-checkbox shrink-0 w-4 h-4 text-tint rounded-sm shadow-xs cursor-pointer focus:border-tint focus:ring-tint" wire:model.live="values.{{ $key }}">
                                        @break
                                    @case ('color')
                                        <div class="flex items-center gap-2">
                                            <x-edit.input id="record-{{ $key }}" width="w-28" placeholder="#RRGGBB" wire:model.blur="values.{{ $key }}" />
                                            <input type="color" class="shrink-0 w-8 h-8 p-0 bg-transparent border-0 rounded-md cursor-pointer" value="{{ preg_match('/^#[0-9a-fA-F]{6}/', (string) $values[$key]) ? strtolower(substr($values[$key], 0, 7)) : '#000000' }}" aria-label="{{ $field['name'] }}" x-on:change="$wire.set('values.{{ $key }}', $event.target.value)">
                                        </div>
                                        @break
                                    @case ('date')
                                        <x-edit.input id="record-{{ $key }}" width="w-auto" type="date" wire:model.change="values.{{ $key }}" />
                                        @break
                                    @case ('datetime')
                                        <x-edit.input id="record-{{ $key }}" width="w-auto" type="datetime-local" wire:model.change="values.{{ $key }}" />
                                        @break
                                    @case ('subject')
                                        @include('livewire.staff.partials.subject-picker', [
                                            'pickerID' => 'record-' . $key,
                                            'searchModel' => 'subjectSearches.' . $key,
                                            'matches' => $this->subjectMatches[$key] ?? [],
                                            'pickedRows' => array_filter([$this->pickedSubjects[$key] ?? null]),
                                            'pickAction' => 'pickSubject(' . \Illuminate\Support\Js::from($key) . ', ',
                                            'removeAction' => 'clearSubject(' . \Illuminate\Support\Js::from($key) . ')',
                                            'placeholder' => $field['placeholder'] ?? __('Search'),
                                            'emptyText' => $field['emptyText'] ?? __('Nothing picked.'),
                                            'isDisabled' => $this->subjectKind($key) === null,
                                        ])
                                        @break
                                    @case ('number')
                                        <x-edit.input id="record-{{ $key }}" width="w-1/2" type="number" min="0" step="1" inputmode="numeric" placeholder="{{ $field['placeholder'] ?? '' }}" wire:model.blur="values.{{ $key }}" />
                                        @break
                                    @default
                                        <x-edit.input id="record-{{ $key }}" :width="$isStacked ? 'w-full' : 'w-1/2'" :align="$isStacked ? 'left' : 'right'" placeholder="{{ $field['placeholder'] ?? '' }}" wire:model.blur="values.{{ $key }}" />
                                @endswitch
                            </x-edit.row>
                        @endforeach
                    </div>
                </section>
            @endforeach

            @if ($hasImages)
                <section>
                    <h2 class="mb-3 pl-1 text-lg font-bold">{{ $this->imagesName() }}</h2>

                    <div class="flex flex-col gap-3 pt-3 pb-3 pl-4 pr-4 bg-secondary rounded-xl">
                        <div class="flex flex-wrap gap-3" @if (!$isSingleImage) wire:sort="sortImages" @endif>
                            @foreach ($this->images as $image)
                                <figure @class(['relative w-28', 'cursor-grab' => !$isSingleImage]) wire:key="record-image-{{ $image->id }}" @if (!$isSingleImage) wire:sort:item="{{ $image->id }}" @endif>
                                    <div class="relative overflow-hidden bg-tertiary rounded-lg">
                                        <img class="w-full h-28 object-contain" src="{{ $image->getFullUrl() }}" alt="{{ $image->name }}" loading="lazy" draggable="false">
                                        <div class="absolute inset-0 border border-solid border-black/20 rounded-lg"></div>
                                    </div>

                                    <button type="button" class="mt-1 text-xs text-red-500 cursor-pointer hover:underline" wire:sort:ignore wire:click="removeImage({{ $image->id }})">{{ __('Remove') }}</button>
                                </figure>
                            @endforeach

                            @foreach ($newImages as $index => $newImage)
                                <figure class="relative w-28" wire:key="record-new-image-{{ $index }}" wire:sort:ignore>
                                    <div class="relative overflow-hidden bg-tertiary rounded-lg">
                                        <img class="w-full h-28 object-contain" src="{{ $newImage->isPreviewable() ? $newImage->temporaryUrl() : '' }}" alt="{{ $newImage->getClientOriginalName() }}">
                                        <div class="absolute inset-0 border border-solid border-black/20 rounded-lg"></div>
                                    </div>

                                    <button type="button" class="mt-1 text-xs text-red-500 cursor-pointer hover:underline" wire:click="removeNewImage({{ $index }})">{{ __('Remove') }}</button>
                                </figure>
                            @endforeach

                            <label wire:sort:ignore @class(['flex items-center justify-center w-28 h-28 bg-tertiary text-sm text-tint text-center rounded-lg cursor-pointer hover:underline', 'opacity-50 pointer-events-none' => !$this->canAddImages])>
                                {{ __('Add Image') }}
                                <input class="sr-only" type="file" accept="image/*" @if (!$isSingleImage) multiple @endif @disabled(!$this->canAddImages) wire:model="pickedImages">
                            </label>
                        </div>

                        <x-input-error for="newImages" />
                        <x-input-error for="newImages.*" />
                    </div>

                    @if (!$isSingleImage)
                        <p class="mt-2 pl-1 text-xs text-secondary">{{ __('Drag images to change their order. New images go last until you save.') }}</p>
                    @endif
                </section>
            @endif

            @if ($extrasView !== null)
                @include($extrasView)
            @endif

            @if ($this->canDelete)
                <section>
                    <div class="flex items-center gap-3 min-h-11 pt-1.5 pb-1.5 pl-4 pr-4 bg-secondary rounded-xl" x-data="{ isConfirming: false }">
                        <p class="flex-1 min-w-0 text-sm text-secondary" x-text="isConfirming ? @js(__('Press again to delete it for good.')) : @js(__('Deleting can’t be undone from here.'))">{{ __('Deleting can’t be undone from here.') }}</p>

                        <button type="button" class="shrink-0 text-sm text-red-500 cursor-pointer hover:underline" x-show="!isConfirming" x-on:click="isConfirming = true">{{ __('Delete') }}</button>
                        <button type="button" class="shrink-0 text-sm text-red-500 cursor-pointer hover:underline" x-show="isConfirming" x-cloak wire:click="delete">{{ __('Delete') }}</button>
                    </div>
                </section>
            @endif
        </div>
    </div>

    <div class="sticky bottom-0 z-10 pt-8 pb-4">
        <x-edge-blur edge="bottom" height="100%" plateau="calc(100% - 2rem)" />

        <div class="relative xl:safe-area-inset">
            <div class="flex flex-wrap items-center gap-3 pl-4 pr-4">
                @if ($recordID === null)
                    <p class="font-semibold">{{ __('New') }}</p>
                @else
                    <p class="font-semibold">{{ trans_choice('{0} No changes|{1} 1 change|[2,*] :count changes', $this->changeCount) }}</p>
                @endif

                <div class="flex items-center gap-4 ml-auto">
                    <button type="button" @class(['text-sm text-tint cursor-pointer hover:underline', 'invisible' => $this->changeCount === 0 || $recordID === null]) wire:click="discard">{{ __('Discard') }}</button>

                    <button
                        type="button"
                        @class([
                            'pt-2 pb-2 pl-4 pr-4 text-sm font-semibold rounded-lg cursor-pointer',
                            'bg-tint btn-text-tinted hover:bg-tint-800' => $recordID === null || $this->changeCount > 0,
                            'bg-tertiary text-primary' => $recordID !== null && $this->changeCount === 0,
                        ])
                        wire:click="save"
                        wire:loading.attr="disabled"
                    >
                        {{ $recordID === null ? __('Add') : __('Save') }}
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
