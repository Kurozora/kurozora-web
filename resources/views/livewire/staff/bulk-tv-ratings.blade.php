<div class="xl:safe-area-inset" data-unsaved-changes="{{ $this->hasUnsavedChanges ? 'true' : 'false' }}">
    <div class="flex flex-col gap-6 pl-4 pr-4">
        <section class="flex flex-col gap-4 pt-4 pb-4 pl-4 pr-4 bg-secondary rounded-xl">
            <x-segmented-control
                :label="__('Kind')"
                :options="['anime' => __('Anime'), 'manga' => __('Manga'), 'novels' => __('Novels'), 'games' => __('Games'), 'live-action' => __('Live Action')]"
                :selected="$kind"
                wire-model="kind"
            />

            <div class="flex flex-wrap gap-3">
                <div class="flex-1 min-w-48">
                    <label class="block text-sm font-semibold mb-2" for="bulk-tv-search">{{ __('Name') }}</label>
                    <x-search-field id="bulk-tv-search" model="search" :placeholder="__('Search by name')" />
                </div>

                <div class="w-28">
                    <label class="block text-sm font-semibold mb-2" for="bulk-tv-year">{{ __('Year') }}</label>
                    <x-input id="bulk-tv-year" class="w-full [appearance:textfield] [&::-webkit-inner-spin-button]:appearance-none [&::-webkit-outer-spin-button]:appearance-none" type="number" min="1900" max="2100" inputmode="numeric" placeholder="{{ __('Any') }}" wire:model.live.debounce.400ms="year" />
                </div>

                <div class="w-32">
                    <label class="block text-sm font-semibold mb-2" for="bulk-tv-nsfw">{{ __('NSFW') }}</label>
                    <x-select id="bulk-tv-nsfw" wire:model.live="nsfw">
                        <option value="">{{ __('Any') }}</option>
                        <option value="1">{{ __('Yes') }}</option>
                        <option value="0">{{ __('No') }}</option>
                    </x-select>
                </div>

                <div class="w-56">
                    <label class="block text-sm font-semibold mb-2" for="bulk-tv-current">{{ __('Current TV Rating') }}</label>
                    <x-select id="bulk-tv-current" wire:model.live="currentTvRating">
                        <option value="">{{ __('Any') }}</option>
                        @foreach ($this->tvRatings as $tvRatingID => $tvRatingName)
                            <option value="{{ $tvRatingID }}">{{ $tvRatingName }}</option>
                        @endforeach
                    </x-select>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-sm">
                <p class="flex-1 min-w-0 text-secondary">
                    {{ $this->isFiltered
                        ? trans_choice('{0} No titles match.|{1} 1 title matches.|[2,*] :count titles match.', $this->matches->count()) . ($this->matches->count() >= \App\Livewire\Staff\BulkTvRatings::MATCH_LIMIT ? ' ' . __('Only the first :x show. Narrow the filters to see the rest.', ['x' => \App\Livewire\Staff\BulkTvRatings::MATCH_LIMIT]) : '')
                        : __('Use the filters to find titles.') }}
                </p>

                <button type="button" class="text-tint cursor-pointer hover:underline" wire:click="pickAllShown">{{ __('Pick All Shown') }}</button>
                <button type="button" class="text-tint cursor-pointer hover:underline" wire:click="clearPicks">{{ __('Clear Picks') }}</button>
            </div>

            <div class="h-96 overflow-y-auto bg-primary rounded-lg">
                @if ($this->matches->isEmpty())
                    <p class="flex items-center justify-center h-full pl-6 pr-6 text-sm text-secondary text-center">{{ $this->isFiltered ? __('No titles match the filters.') : __('Titles matching the filters show here.') }}</p>
                @endif

                @foreach ($this->matches as $title)
                    <label class="flex items-center gap-3 pt-2 pb-2 pl-3 pr-3 text-sm cursor-pointer hover:bg-tertiary" wire:key="bulk-tv-title-{{ $kind }}-{{ $title->getKey() }}">
                        <input
                            type="checkbox"
                            class="form-checkbox shrink-0 w-4 h-4 text-tint rounded-sm shadow-xs focus:border-tint focus:ring-tint"
                            value="{{ $title->getKey() }}"
                            wire:model.live="pickedIDs"
                        />

                        @php
                            $isNSFW = \App\Support\EntryPresentation::isAboveViewerTvRating($title);
                        @endphp

                        <span class="flex items-center justify-center shrink-0 w-8 h-11">
                            <x-media-artwork class="w-full overflow-hidden" :kind="$libraryKind" fill-style="fill: var(--bg-primary-color);">
                                <img
                                    @class(['w-full h-full object-cover', 'blur-sm scale-125' => $isNSFW])
                                    src="{{ \App\Support\EntryPresentation::firstImage($title, \App\Enums\MediaCollection::Poster, 'anime_poster') }}"
                                    alt=""
                                    loading="lazy"
                                >
                            </x-media-artwork>
                        </span>

                        <span class="flex flex-col flex-1 min-w-0">
                            <span class="flex flex-wrap items-center gap-x-2 break-words">
                                {{ $title->title }}

                                @if ($isNSFW)
                                    <x-staff.nsfw-badge />
                                @endif
                            </span>
                            <span class="text-secondary">{{ collect([$yearOf($title), $this->tvRatings[$title->tv_rating_id] ?? null])->filter()->implode(' · ') }}</span>
                        </span>
                    </label>
                @endforeach
            </div>
        </section>

        <section class="flex flex-col gap-4 pt-4 pb-4 pl-4 pr-4 bg-secondary rounded-xl">
            <div class="flex flex-wrap gap-3">
                <div class="w-72">
                    <label class="block text-sm font-semibold mb-2" for="bulk-tv-new">{{ __('New TV Rating') }}</label>
                    <x-select id="bulk-tv-new" wire:model="tvRating">
                        <option value="">{{ __('Pick a TV rating') }}</option>
                        @foreach ($this->tvRatings as $tvRatingID => $tvRatingName)
                            <option value="{{ $tvRatingID }}">{{ $tvRatingName }}</option>
                        @endforeach
                    </x-select>
                </div>

                <div class="flex-1 min-w-48">
                    <label class="block text-sm font-semibold mb-2" for="bulk-tv-note">{{ __('Note') }}</label>
                    <x-input id="bulk-tv-note" class="w-full" type="text" maxlength="1000" placeholder="{{ __('Why do they get this rating?') }}" wire:model="note" />
                </div>
            </div>

            <div class="flex items-center gap-4">
                <div class="flex-1 min-w-0 min-h-5 text-sm">
                    <x-input-error for="apply" />
                </div>

                <span class="text-sm text-secondary">{{ trans_choice('{0} No titles picked|{1} 1 title picked|[2,*] :count titles picked', count($pickedIDs)) }}</span>

                <x-button wire:click="apply" wire:loading.attr="disabled">{{ __('Apply') }}</x-button>
            </div>
        </section>
    </div>
</div>
