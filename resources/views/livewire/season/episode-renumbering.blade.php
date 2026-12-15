<div>
    <x-dialog-modal model="isRenumbering" maxWidth="md">
        <x-slot:title>
            {{ __('Renumber Episodes') }}
        </x-slot:title>

        <x-slot:content>
            <div class="flex flex-col gap-4 pt-4 pb-4 pl-4 pr-4">
                <p class="text-sm">{{ __('The episodes are numbered 1, 2, 3 and on with no gaps. Each change shows in the episode’s history and locks its numbers against importers.') }}</p>

                <div>
                    <p class="block text-sm font-semibold mb-2">{{ __('Order') }}</p>

                    <x-segmented-control
                        :label="__('Order')"
                        :options="[\App\Services\EpisodeRenumberingService::CURRENT_ORDER => __('Current Order'), \App\Services\EpisodeRenumberingService::AIRED_ORDER => __('Air Date')]"
                        :selected="$order"
                        variant="secondary"
                        wire-model="order"
                    />
                </div>

                <label class="flex items-center gap-3 text-sm cursor-pointer">
                    <input type="checkbox" class="form-checkbox shrink-0 w-4 h-4 text-tint rounded-sm shadow-xs cursor-pointer focus:border-tint focus:ring-tint" wire:model.live="isNumberingOverall">
                    {{ __('Number overall too, continuing from the earlier seasons') }}
                </label>

                <p class="-mb-2 text-sm font-semibold">{{ trans_choice('{0} No episodes change|{1} 1 episode changes|[2,*] :count episodes change', $this->changes->count()) }}</p>

                <div class="h-41 pt-2 pb-2 pl-3 pr-3 bg-secondary rounded-lg overflow-y-auto">
                    @forelse ($this->changes as $change)
                        <div class="flex items-center justify-between h-8 gap-3 text-sm" wire:key="renumber-{{ $change['episode']->id }}">
                            <span class="min-w-0 truncate">{{ $change['episode']->title }}</span>
                            <span class="shrink-0 text-secondary">
                                {{ __(':x to :y', ['x' => $change['oldNumber'], 'y' => $change['newNumber']]) }}
                                @if ($change['oldNumberTotal'] !== $change['newNumberTotal'])
                                    · {{ __('overall :x to :y', ['x' => $change['oldNumberTotal'], 'y' => $change['newNumberTotal']]) }}
                                @endif
                            </span>
                        </div>
                    @empty
                        <p class="flex items-center justify-center h-full text-sm text-secondary">{{ __('The episodes are already numbered this way.') }}</p>
                    @endforelse
                </div>

                <div>
                    <label class="block text-sm font-semibold mb-2" for="renumber-note">{{ __('Note') }}</label>

                    <x-textarea id="renumber-note" rows="2" maxlength="1000" placeholder="{{ __('Episodes 13 and 14 were swapped.') }}" wire:model="note" />

                    <x-input-error for="note" class="mt-1" />
                </div>
            </div>
        </x-slot:content>

        <x-slot:footer>
            <x-outlined-button wire:click="$set('isRenumbering', false)" wire:loading.attr="disabled">
                {{ __('Cancel') }}
            </x-outlined-button>

            <x-button class="ml-2" wire:click="renumber" wire:loading.attr="disabled" :disabled="$this->changes->isEmpty()">
                {{ __('Renumber') }}
            </x-button>
        </x-slot:footer>
    </x-dialog-modal>
</div>
