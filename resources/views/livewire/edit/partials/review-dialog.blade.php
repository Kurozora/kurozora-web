<x-dialog-modal model="isReviewing" maxWidth="md">
    <x-slot:title>
        {{ __('Review Changes') }}
    </x-slot:title>

    <x-slot:content>
        <div class="flex flex-col pt-2 pb-4 pl-4 pr-4">
            @if (!empty($this->possibleDuplicates))
                <div class="mb-2 pt-3 pb-3 border-b border-primary">
                    <p class="text-xs font-semibold text-secondary">{{ __('Already on Kurozora?') }}</p>

                    <ul class="flex flex-col gap-2 mt-2 mb-0 ml-0">
                        @foreach ($this->possibleDuplicates as $duplicate)
                            <li class="list-none" wire:key="duplicate-{{ md5($duplicate['label'] . $duplicate['url']) }}">
                                <{{ $duplicate['url'] === null ? 'span' : 'a' }} class="flex items-center gap-3" @if ($duplicate['url'] !== null) href="{{ $duplicate['url'] }}" target="_blank" @endif>
                                    <x-edit.thumbnail :url="$duplicate['image']" class="h-11 w-8" />

                                    <span class="flex flex-col min-w-0">
                                        <span @class(['text-sm break-words', 'text-tint' => $duplicate['url'] !== null])>{{ $duplicate['label'] }}</span>
                                        <span class="text-xs text-secondary break-words">{{ $duplicate['detail'] }}</span>
                                    </span>
                                </{{ $duplicate['url'] === null ? 'span' : 'a' }}>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <dl>
                @foreach ($this->reviewChanges as $change)
                    <div class="pt-3 pb-3 border-b border-primary" wire:key="review-{{ $change['id'] }}">
                        <div class="flex items-baseline justify-between gap-2">
                            <dt class="flex flex-wrap items-baseline gap-x-2 text-xs">
                                <span class="font-semibold text-secondary">{{ $change['label'] }}</span>

                                @if (!$change['goesLive'] && in_array(true, array_column($this->reviewChanges, 'goesLive'), true))
                                    <span class="text-secondary">{{ __('Needs Review') }}</span>
                                @endif
                            </dt>

                            @if (isset($change['undoCall']))
                                <button type="button" class="text-xs text-tint cursor-pointer hover:underline" wire:click="{{ $change['undoCall'] }}">{{ __('Undo') }}</button>
                            @elseif ($change['entry'] === null)
                                <button type="button" class="text-xs text-tint cursor-pointer hover:underline" wire:click="undo('{{ $change['key'] }}')">{{ __('Undo') }}</button>
                            @elseif (in_array($change['key'], $this::ROW_FIELDS, true))
                                <button type="button" class="text-xs text-tint cursor-pointer hover:underline" wire:click="undoRow('{{ $change['key'] }}', {{ \Illuminate\Support\Js::from($change['entry']) }})">{{ __('Undo') }}</button>
                            @else
                                <button type="button" class="text-xs text-tint cursor-pointer hover:underline" wire:click="undoListEntry('{{ $change['key'] }}', {{ \Illuminate\Support\Js::from($change['entry']) }})">{{ __('Undo') }}</button>
                            @endif
                        </div>

                        <x-contribution-change-values :text-diff="$change['textDiff']" :old-value="$change['oldValue']" :new-value="$change['newValue']" :is-removal="$change['isRemoval']" :old-images="$change['oldImages'] ?? []" :new-images="$change['newImages'] ?? []" />
                    </div>
                @endforeach
            </dl>

            <div class="mt-4 bg-secondary rounded-xl">
                <x-edit.row for="edit-note" :label="__('Note')" :is-stacked="true">
                    <textarea id="edit-note" class="w-full p-0 bg-transparent border-0 text-primary shadow-none resize-none focus:ring-0 focus:outline-none placeholder:text-secondary" rows="2" maxlength="1000" placeholder="{{ __('What you changed, and why') }}" wire:model="note"></textarea>
                </x-edit.row>

                <x-edit.row for="edit-source" :label="__('Source')" :help="$this->isSourceRequired ? __('Needed for every change except synopses, taglines, and other names. An official website or a reference like Wikipedia works best.') : null" :is-stacked="true">
                    <x-edit.input id="edit-source" align="left" type="url" placeholder="https://example.com" wire:model="sourceURL" />
                </x-edit.row>
            </div>

            <x-input-error for="note" class="mt-2" />
            <x-input-error for="sourceURL" class="mt-2" />
            <x-input-error for="submission" class="mt-2" />
        </div>
    </x-slot:content>

    <x-slot:footer>
        <div class="flex flex-wrap items-center gap-3">
            <p class="grow text-xs text-left text-secondary">{{ $this->submissionNote }}</p>

            <button type="button" class="pt-2 pb-2 pl-4 pr-4 bg-tertiary text-sm text-primary font-semibold rounded-lg cursor-pointer" wire:click="$set('isReviewing', false)">{{ __('Keep Editing') }}</button>
            <button type="button" class="pt-2 pb-2 pl-4 pr-4 bg-tint btn-text-tinted text-sm font-semibold rounded-lg cursor-pointer hover:bg-tint-800" wire:click="save" wire:loading.attr="disabled">{{ __('Submit') }}</button>
        </div>
    </x-slot:footer>
</x-dialog-modal>
