@php
    $import = $this->import;
    $firstRow = array_values(array_filter($import['inputs'], fn (array $input) => in_array($input['kind'], ['text', 'number'], true)));
    $secondRow = array_values(array_filter($import['inputs'], fn (array $input) => in_array($input['kind'], ['choices', 'toggle'], true)));
@endphp

<div class="xl:safe-area-inset" data-unsaved-changes="{{ $this->hasUnsavedChanges ? 'true' : 'false' }}">
    <div class="flex flex-col gap-8 pl-4 pr-4">
        <section class="flex flex-col gap-4 pt-4 pb-4 pl-4 pr-4 bg-secondary rounded-xl">
            <div>
                <label class="block text-sm font-semibold mb-2" for="catalog-import">{{ __('Import') }}</label>

                <x-select id="catalog-import" wire:model.live="importKey">
                    @foreach ($this->imports as $key => $option)
                        <option value="{{ $key }}">{{ $option['name'] }}</option>
                    @endforeach
                </x-select>

                <p class="h-10 mt-2 text-sm text-secondary">{{ $import['detail'] }}</p>
            </div>

            <div class="flex flex-col gap-3 h-39" wire:key="catalog-import-inputs-{{ $importKey }}">
                <div class="flex gap-3 h-18">
                    @forelse ($firstRow as $input)
                        <div class="flex-1 min-w-0">
                            <label class="block text-sm font-semibold mb-2" for="catalog-import-{{ $input['key'] }}">{{ $input['name'] }}</label>

                            <x-input
                                id="catalog-import-{{ $input['key'] }}"
                                class="w-full [appearance:textfield] [&::-webkit-inner-spin-button]:appearance-none [&::-webkit-outer-spin-button]:appearance-none"
                                :type="$input['kind'] === 'number' ? 'number' : 'text'"
                                autocomplete="off"
                                placeholder="{{ $input['placeholder'] ?? $input['name'] }}"
                                wire:model="values.{{ $input['key'] }}"
                            />
                        </div>
                    @empty
                        <p class="text-sm text-secondary">{{ __('This import has nothing to set.') }}</p>
                    @endforelse
                </div>

                <div class="flex flex-wrap items-center gap-x-6 gap-y-2 h-18">
                    @foreach ($secondRow as $input)
                        @if ($input['kind'] === 'choices')
                            <fieldset class="flex flex-wrap items-center gap-x-4 gap-y-2">
                                <legend class="sr-only">{{ $input['name'] }}</legend>

                                @foreach ($input['choices'] as $choice)
                                    <x-checkbox value="{{ $choice['value'] }}" wire:model="values.{{ $input['key'] }}">{{ $choice['name'] }}</x-checkbox>
                                @endforeach
                            </fieldset>
                        @else
                            <x-checkbox wire:model="values.{{ $input['key'] }}">{{ $input['name'] }}</x-checkbox>
                        @endif
                    @endforeach
                </div>
            </div>

            <div class="flex items-center gap-4">
                <div class="flex-1 min-w-0 min-h-5">
                    <x-input-error for="import" />
                </div>

                <x-button wire:click="start" wire:loading.attr="disabled">{{ __('Start Import') }}</x-button>
            </div>
        </section>

        <section class="flex flex-col gap-2">
            <h2 class="pl-1 text-lg font-bold">{{ __('Recent Imports') }}</h2>

            <div class="flex flex-col bg-secondary rounded-xl overflow-hidden">
                @forelse ($this->recentRuns as $run)
                    @if (!$loop->first)
                        <x-settings.separator />
                    @endif

                    <div class="flex flex-wrap items-center gap-x-4 gap-y-1 pt-3 pb-3 pl-4 pr-4 text-sm" wire:key="import-run-{{ $run->id }}">
                        <div class="flex flex-col flex-1 min-w-0">
                            <span class="font-semibold">{{ $run->importer->description }}</span>
                            <span class="text-secondary break-all">{{ $run->name }}</span>
                        </div>

                        <span class="flex items-center gap-2">
                            @if ($run->startedBy !== null)
                                <x-user.avatar class="w-6 h-6" :user="$run->startedBy" />
                            @endif

                            <span>{{ $run->startedBy?->username ?? __('Schedule') }}</span>
                        </span>

                        <span>{{ $run->status->description }}</span>
                        <time class="text-secondary" datetime="{{ $run->started_at?->toIso8601String() }}">{{ $run->started_at?->diffForHumans() }}</time>
                    </div>
                @empty
                    <p class="pt-3 pb-3 pl-4 pr-4 text-sm text-secondary">{{ __('No imports ran yet.') }}</p>
                @endforelse
            </div>
        </section>
    </div>
</div>
