<div>
    <x-dialog-modal model="isRefreshing" maxWidth="md">
        <x-slot:title>
            {{ __('Refresh from Sources') }}
        </x-slot:title>

        <x-slot:content>
            <div class="flex flex-col gap-4 pt-4 pb-4 pl-4 pr-4">
                <p class="text-sm">{{ __('The sources run in the background and update the fields nobody locked. Every change shows in History.') }}</p>

                <div class="flex flex-col bg-secondary rounded-xl">
                    @foreach ($this->sources as $key => $source)
                        <label @class(['flex items-start gap-3 pt-3 pb-3 pl-4 pr-4', 'cursor-pointer' => $source['missing'] === null]) wire:key="refresh-source-{{ $key }}">
                            <input
                                type="checkbox"
                                class="form-checkbox shrink-0 mt-0.5 w-4 h-4 text-tint rounded-sm shadow-xs focus:border-tint focus:ring-tint"
                                value="{{ $key }}"
                                wire:model="sourceKeys"
                                @disabled($source['missing'] !== null)
                            />

                            <span class="flex flex-col flex-1 min-w-0">
                                <span @class(['font-semibold', 'text-secondary' => $source['missing'] !== null])>{{ $source['name'] }}</span>
                                <span class="text-sm text-secondary">{{ $source['missing'] ?? $source['detail'] }}</span>
                            </span>
                        </label>
                    @endforeach
                </div>

                <div class="min-h-5">
                    <x-input-error for="sources" />
                </div>
            </div>
        </x-slot:content>

        <x-slot:footer>
            <x-outlined-button wire:click="$set('isRefreshing', false)" wire:loading.attr="disabled">
                {{ __('Cancel') }}
            </x-outlined-button>

            <x-button class="ml-2" wire:click="refresh" wire:loading.attr="disabled">
                {{ __('Refresh') }}
            </x-button>
        </x-slot:footer>
    </x-dialog-modal>
</div>
