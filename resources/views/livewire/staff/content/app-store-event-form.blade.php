<div data-unsaved-changes="{{ $this->hasUnsavedChanges ? 'true' : 'false' }}">
    <div class="xl:safe-area-inset">
        <div class="flex flex-col gap-8 pl-4 pr-4">
            <section>
                <h2 class="mb-3 pl-1 text-lg font-bold">{{ __('Anime') }}</h2>

                <div class="bg-secondary rounded-xl">
                    <x-edit.row :label="__('Anime')" for="event-anime" :is-stacked="true" :help="__('The card and details page are drawn from its key art.')">
                        @include('livewire.staff.partials.subject-picker', [
                            'pickerID' => 'event-anime',
                            'searchModel' => 'animeSearch',
                            'matches' => $this->animeMatches,
                            'pickedRows' => $this->anime === null ? [] : [['id' => $this->anime->id, ...\App\Support\StaffSubjectSearch::row($this->anime)]],
                            'pickAction' => 'pickAnime(',
                            'removeAction' => 'clearAnime',
                            'placeholder' => __('Search for the anime'),
                            'emptyText' => __('No anime picked.'),
                            'isDisabled' => false,
                        ])
                        <x-input-error for="values.anime_id" />
                    </x-edit.row>
                </div>
            </section>

            <section>
                <h2 class="mb-3 pl-1 text-lg font-bold">{{ __('Event') }}</h2>

                <div class="bg-secondary rounded-xl">
                    <x-edit.row :label="__('Badge')" for="event-badge" :help="__('The event type Apple draws on the card.')">
                        <x-edit.select id="event-badge" :value="$this->badgeNames[$values['badge']] ?? ''" wire:model.live="values.badge">
                            @foreach ($this->badgeNames as $badge => $badgeName)
                                <option value="{{ $badge }}">{{ $badgeName }}</option>
                            @endforeach
                        </x-edit.select>
                    </x-edit.row>

                    @foreach (['name' => [__('Name'), __('Name the event'), __('Title case, :x characters at most, never a call to action.', ['x' => \App\Services\AppStoreAnimeEventService::COPY_LIMITS['name']])], 'short_description' => [__('Short Description'), __('Card text'), __('Sentence case, :x characters at most.', ['x' => \App\Services\AppStoreAnimeEventService::COPY_LIMITS['short']])], 'long_description' => [__('Long Description'), __('Details page text'), __('Sentence case, :x characters at most.', ['x' => \App\Services\AppStoreAnimeEventService::COPY_LIMITS['long']])]] as $key => [$label, $placeholder, $help])
                        <x-edit.row :label="$label" :for="'event-' . $key" :is-stacked="true" :help="$help" wire:key="event-{{ $key }}">
                            <x-edit.input id="event-{{ $key }}" align="left" placeholder="{{ $placeholder }}" wire:model.blur="values.{{ $key }}" />
                            <x-input-error for="values.{{ $key }}" />
                        </x-edit.row>
                    @endforeach

                    <x-edit.row :label="__('Deep Link')" for="event-deep-link" :is-stacked="true" :help="__('Leave it empty to open the anime in the app.')">
                        <x-edit.input id="event-deep-link" align="left" placeholder="{{ __('Where the event opens the app') }}" wire:model.blur="values.deep_link" />
                        <x-input-error for="values.deep_link" />
                    </x-edit.row>

                    <x-edit.row :label="__('Priority')" for="event-priority">
                        <x-edit.select id="event-priority" :value="$values['priority'] === 'HIGH' ? __('High') : __('Normal')" wire:model.live="values.priority">
                            <option value="NORMAL">{{ __('Normal') }}</option>
                            <option value="HIGH">{{ __('High') }}</option>
                        </x-edit.select>
                    </x-edit.row>

                    <x-edit.row :label="__('Purchase Required')" for="event-purchase">
                        <input id="event-purchase" type="checkbox" class="form-checkbox shrink-0 w-4 h-4 text-tint rounded-sm shadow-xs cursor-pointer focus:border-tint focus:ring-tint" wire:model.live="values.is_purchase_required">
                    </x-edit.row>
                </div>
            </section>

            <section>
                <h2 class="mb-3 pl-1 text-lg font-bold">{{ __('Schedule') }}</h2>

                <div class="bg-secondary rounded-xl">
                    @foreach (['publishes_at' => [__('Publishes'), __('In UTC. Apple allows publishing :x days before the start at most.', ['x' => \App\Jobs\CreateAppStoreAnimeEvent::MAX_PUBLISH_LEAD_DAYS])], 'starts_at' => [__('Starts'), __('In UTC.')], 'ends_at' => [__('Ends'), __('In UTC. Apple allows :x days at most.', ['x' => \App\Jobs\CreateAppStoreAnimeEvent::MAX_EVENT_DAYS])]] as $key => [$label, $help])
                        <x-edit.row :label="$label" :for="'event-' . $key" :is-stacked="true" :help="$help" wire:key="event-{{ $key }}">
                            <x-edit.input id="event-{{ $key }}" width="w-auto" align="left" type="datetime-local" wire:model.change="values.{{ $key }}" />
                            <x-input-error for="values.{{ $key }}" />
                        </x-edit.row>
                    @endforeach
                </div>
            </section>

            <section>
                <h2 class="mb-3 pl-1 text-lg font-bold">{{ __('Locales') }}</h2>

                <div class="bg-secondary rounded-xl">
                    @foreach ($this->localeNames as $locale => $localeName)
                        <x-edit.row :label="$localeName" :for="'event-locale-' . $locale" wire:key="event-locale-{{ $locale }}">
                            <input id="event-locale-{{ $locale }}" type="checkbox" value="{{ $locale }}" class="form-checkbox shrink-0 w-4 h-4 text-tint rounded-sm shadow-xs cursor-pointer focus:border-tint focus:ring-tint disabled:opacity-50" @disabled($locale === \App\Services\AppStoreAnimeEventService::PRIMARY_LOCALE) wire:model.live="values.locales">
                        </x-edit.row>
                    @endforeach
                </div>

                <p class="mt-2 pl-1 text-xs text-secondary">{{ __('Every locale gets its own copy. The artwork has no text, so every locale shares it.') }}</p>
            </section>

            <section>
                <div class="bg-secondary rounded-xl">
                    <x-edit.row :label="__('Submit for Review')" for="event-submit" :help="__('Leave it off to keep the event a draft in App Store Connect. While App Review holds its limit of submissions, the event waits and the daily premiere run submits it.')">
                        <input id="event-submit" type="checkbox" class="form-checkbox shrink-0 w-4 h-4 text-tint rounded-sm shadow-xs cursor-pointer focus:border-tint focus:ring-tint" wire:model.live="values.is_submitted">
                    </x-edit.row>
                </div>
            </section>
        </div>
    </div>

    <div class="sticky bottom-0 z-10 pt-8 pb-4">
        <x-edge-blur edge="bottom" height="100%" plateau="calc(100% - 2rem)" />

        <div class="relative xl:safe-area-inset">
            <div class="flex flex-wrap items-center gap-3 pl-4 pr-4">
                <p class="flex-1 min-w-0 text-sm text-secondary">{{ __('Creates the event in App Store Connect with art for every locale picked.') }}</p>

                <button
                    type="button"
                    class="pt-2 pb-2 pl-4 pr-4 bg-tint btn-text-tinted text-sm font-semibold rounded-lg cursor-pointer hover:bg-tint-800"
                    wire:click="create"
                    wire:loading.attr="disabled"
                >
                    {{ __('Create Event') }}
                </button>
            </div>
        </div>
    </div>
</div>
