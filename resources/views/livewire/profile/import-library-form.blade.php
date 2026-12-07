<form wire:submit="importUserLibrary">
    <x-settings.header
        :image-url="$this->serviceIconUrl"
        :title="__('Move From Another Service')"
        :description="__('Export your library from other services, so you can import it to your :x library.', ['x' => config('app.name')])"
    />

    <div class="xl:safe-area-inset">
        <div class="flex flex-col gap-6 pl-4 pr-4">
            <div class="flex flex-col gap-2">
                <x-settings.section>
                    <x-settings.select-row :title="__('Service')" :value="$this->importService ? $this->importService->description : __('Select')" wire:model.live="state.import_service">
                        <option value="-1" hidden>{{ __('Select service') }}</option>

                        @foreach (App\Enums\ImportService::asSelectArray() as $value => $importService)
                            <option value="{{ $value }}">{{ $importService }}</option>
                        @endforeach
                    </x-settings.select-row>

                    <x-settings.separator />

                    <x-settings.select-row :title="__('Behavior')" :value="$this->importBehavior ? __($this->importBehavior->description) : __('Select')" wire:model.live="state.import_behavior">
                        <option value="-1" hidden>{{ __('Select behavior') }}</option>

                        @foreach (App\Enums\ImportBehavior::asSelectArray() as $value => $importBehavior)
                            <option value="{{ $value }}">{{ __($importBehavior) }}</option>
                        @endforeach
                    </x-settings.select-row>
                </x-settings.section>

                @if ($errorMessage = $errors->first('import_service') ?: $errors->first('import_behavior'))
                    <p class="pl-4 pr-4 text-sm text-red-600">{{ $errorMessage }}</p>
                @else
                    <p class="pl-4 pr-4 text-sm text-secondary">
                        {{ __('Selecting "overwrite" will replace your :x library with the imported one from the file.', ['x' => config('app.name')]) }}
                        {{ __('Selecting "merge" will add missing items to your :x library. If an item exists then the tracking information in your :x library will be updated with the imported one from the file.', ['x' => config('app.name')]) }}
                    </p>
                @endif
            </div>

            <div class="flex flex-col gap-2">
                <x-settings.section>
                    <div class="pt-3 pb-3 pl-4 pr-4">
                        <x-input-file id="library_file" accept=".xml,.gz,.zip" wire:model="state.library_file" />
                    </div>
                </x-settings.section>

                @if ($errorMessage = $errors->first('library_file'))
                    <p class="pl-4 pr-4 text-sm text-red-600">{{ $errorMessage }}</p>
                @else
                    <p class="pl-4 pr-4 text-sm text-secondary">{{ __(':x does not guarantee all shows and mangas will be imported to your library. Once the request has been processed a notification which contains the status of the import request will be sent. Furthermore, the uploaded file is deleted as soon as the import request has been processed.', ['x' => config('app.name')]) }}</p>
                @endif
            </div>

            <div class="flex items-center justify-end gap-3">
                <x-action-message on="saved">
                    {{ __('Import started.') }}
                </x-action-message>

                <x-button>
                    {{ __('Import') }}
                </x-button>
            </div>
        </div>
    </div>
</form>
