<div>
    <div class="flex flex-col gap-6 pl-4 pr-4 lg:flex-row lg:items-start">
        <nav class="hidden sticky top-26 z-10 shrink-0 flex-col gap-1 w-64 pt-2 pb-2 pl-2 pr-2 bg-secondary rounded-xl lg:flex">
            @island(name: 'section-list', always: true)
            @foreach ($this->sectionNames as $sectionKey => $sectionName)
                <button
                    type="button"
                    class="group flex items-center justify-between gap-2 pt-2 pb-2 pl-3 pr-3 rounded-lg text-sm text-left cursor-pointer hover:bg-tertiary data-[selected]:bg-tint data-[selected]:btn-text-tinted"
                    data-edit-section="{{ $sectionKey }}"
                    @if ($section === $sectionKey) data-selected @endif
                >
                    <span>{{ $sectionName }}</span>

                    @if ($this->sectionStates[$sectionKey]['hasError'])
                        <span class="shrink-0 w-2 h-2 bg-red-500 rounded-full"></span>
                    @elseif ($this->sectionStates[$sectionKey]['changes'] > 0)
                        <span class="flex items-center justify-center shrink-0 min-w-5 h-5 pl-1.5 pr-1.5 bg-tint btn-text-tinted text-xs font-semibold rounded-full group-data-[selected]:bg-white group-data-[selected]:text-tint">{{ $this->sectionStates[$sectionKey]['changes'] }}</span>
                    @endif
                </button>
            @endforeach
            @endisland
        </nav>

        <div class="flex-1 min-w-0">
            {{-- General --}}
            <section class="flex flex-col gap-8 mb-8 lg:[&:not([data-selected])]:hidden" data-edit-section-panel="general" @if ($section === 'general') data-selected @endif>
                <div>
                    <h2 class="mb-3 pl-1 text-lg font-bold">{{ __('Title & Description') }}</h2>

                    <div class="flex flex-wrap items-center gap-2 mb-3">
                        @foreach ($values['translations'] as $localeKey => $translation)
                            <button
                                type="button"
                                class="group relative pt-1.5 pb-1.5 pl-3 pr-3 bg-secondary text-sm rounded-full cursor-pointer data-[selected]:bg-tint data-[selected]:btn-text-tinted"
                                data-edit-locale="{{ $localeKey }}"
                                wire:key="locale-{{ $localeKey }}"
                                @if ($locale === $localeKey) data-selected @endif
                            >
                                {{ $this->languages[$localeKey] ?? $localeKey }}

                                @if (in_array($localeKey, $this->changedLocales, true))
                                    <span class="absolute top-0 right-0 w-2 h-2 bg-tint rounded-full group-data-[selected]:hidden"></span>
                                @endif
                            </button>
                        @endforeach

                        <details class="relative">
                            <summary class="pt-1.5 pb-1.5 pl-3 pr-3 text-sm text-tint border border-dashed border-primary rounded-full list-none cursor-pointer [&::-webkit-details-marker]:hidden">{{ __('Add Language') }}</summary>

                            <div class="absolute z-20 w-64 mt-2 pt-2 pb-2 pl-2 pr-2 bg-secondary rounded-xl shadow-lg">
                                <input type="search" class="w-full pt-1.5 pb-1.5 pl-2 pr-2 bg-tertiary border-0 text-sm text-primary rounded-md shadow-none focus:ring-0 focus:outline-none placeholder:text-secondary" placeholder="{{ __('Search') }}" data-edit-language-search>

                                <div class="max-h-64 mt-2 overflow-y-auto">
                                    @foreach ($this->languages as $code => $name)
                                        @if (!array_key_exists($code, $values['translations']))
                                            <button type="button" class="block w-full pt-1.5 pb-1.5 pl-2 pr-2 text-sm text-left rounded-md cursor-pointer hover:bg-tertiary" data-edit-language-option wire:click="addLanguage('{{ $code }}')">{{ $name }}</button>
                                        @endif
                                    @endforeach
                                </div>
                            </div>
                        </details>
                    </div>

                    @foreach ($values['translations'] as $localeKey => $translation)
                        <div class="bg-secondary rounded-xl overflow-hidden [&:not([data-selected])]:hidden" data-edit-locale-panel="{{ $localeKey }}" wire:key="locale-panel-{{ $localeKey }}" @if ($locale === $localeKey) data-selected @endif>
                            @foreach (['title', 'tagline'] as $attribute)
                                <x-edit.row :field="'translations.' . $localeKey . '.' . $attribute" :for="'edit-' . $localeKey . '-' . $attribute" :label="$this->fields['translations.*.' . $attribute]->name" :is-changed="in_array('translations.' . $localeKey . '.' . $attribute, $this->changedKeys, true)" :needs-review="in_array('translations.' . $localeKey . '.' . $attribute, $this->waitingKeys, true)" :is-stacked="true">
                                    <x-edit.input id="edit-{{ $localeKey }}-{{ $attribute }}" align="left" placeholder="{{ $this->placeholders['translations.' . $localeKey . '.' . $attribute] }}" wire:model.blur="values.translations.{{ $localeKey }}.{{ $attribute }}" />
                                </x-edit.row>
                            @endforeach

                            <x-edit.row :field="'translations.' . $localeKey . '.synopsis'" :for="'edit-' . $localeKey . '-synopsis'" :label="$this->fields['translations.*.synopsis']->name" :is-changed="in_array('translations.' . $localeKey . '.synopsis', $this->changedKeys, true)" :needs-review="in_array('translations.' . $localeKey . '.synopsis', $this->waitingKeys, true)" :is-stacked="true">
                                <textarea id="edit-{{ $localeKey }}-synopsis" class="w-full min-h-48 p-0 bg-transparent border-0 text-primary leading-relaxed shadow-none resize-y focus:ring-0 focus:outline-none placeholder:text-secondary" rows="10" placeholder="{{ $this->placeholders['translations.' . $localeKey . '.synopsis'] }}" wire:model.blur="values.translations.{{ $localeKey }}.synopsis"></textarea>
                            </x-edit.row>

                            @if (in_array($localeKey, $this->addedLocales, true))
                                <x-settings.separator />

                                <x-settings.action-row variant="destructive" wire:click="removeLanguage('{{ $localeKey }}')">
                                    {{ __('Remove :x', ['x' => $this->languages[$localeKey] ?? $localeKey]) }}
                                </x-settings.action-row>
                            @endif
                        </div>
                    @endforeach
                </div>

                <div>
                    <h2 class="mb-3 pl-1 text-lg font-bold">{{ __('Other Titles') }}</h2>

                    <div class="bg-secondary rounded-xl">
                        <x-edit.row field="original_title" for="edit-original_title" :label="$this->fields['original_title']->name" :is-changed="in_array('original_title', $this->changedKeys, true)" :needs-review="in_array('original_title', $this->waitingKeys, true)" :is-stacked="true">
                            <x-edit.input id="edit-original_title" align="left" placeholder="{{ $this->placeholders['original_title'] }}" wire:model.blur="values.original_title" />
                        </x-edit.row>

                        <x-edit.row field="synonym_titles" for="edit-synonym_titles" :label="$this->fields['synonym_titles']->name" :help="$this->fields['synonym_titles']->helpText()" :is-changed="in_array('synonym_titles', $this->changedKeys, true)" :needs-review="in_array('synonym_titles', $this->waitingKeys, true)" :is-stacked="true">
                            <div class="flex flex-wrap items-center gap-1.5">
                                @foreach ($values['synonym_titles'] as $index => $synonym)
                                    <span class="inline-flex items-center gap-1 pt-1 pb-1 pl-2.5 pr-1.5 bg-tertiary text-sm rounded-md" wire:key="synonym-{{ $index }}-{{ md5($synonym) }}">
                                        {{ $synonym }}

                                        <button type="button" class="text-secondary cursor-pointer hover:text-primary" wire:click="removeSynonym({{ $index }})" title="{{ __('Remove') }}" aria-label="{{ __('Remove') }}">
                                            @svg('xmark', 'fill-current', ['width' => 9])
                                        </button>
                                    </span>
                                @endforeach

                                <x-edit.input id="edit-synonym_titles" width="w-40" align="left" class="pl-1 text-sm" placeholder="{{ __('Another name') }}" wire:model="newSynonym" wire:keydown.enter.prevent="addSynonym" />
                            </div>
                        </x-edit.row>
                    </div>
                </div>

                <div>
                    <h2 class="mb-3 pl-1 text-lg font-bold">{{ __('Details') }}</h2>

                    <div class="bg-secondary rounded-xl">
                        @foreach (['media_type_id', 'source_id', 'status_id', 'country_id', 'tv_rating_id'] as $key)
                            <x-edit.row :field="$key" :for="'edit-' . $key" :label="$this->fields[$key]->name" :help="$this->fields[$key]->helpText()" :is-changed="in_array($key, $this->changedKeys, true)" :needs-review="in_array($key, $this->waitingKeys, true)">
                                <x-edit.select id="edit-{{ $key }}" :value="$this->options[$key][$values[$key]] ?? __('None')" wire:model.live="values.{{ $key }}">
                                    @if (!$this->fields[$key]->isRequired($anime))
                                        <option value="">{{ __('None') }}</option>
                                    @endif

                                    @foreach ($this->options[$key] as $optionValue => $optionName)
                                        <option value="{{ $optionValue }}">{{ $optionName }}</option>
                                    @endforeach
                                </x-edit.select>
                            </x-edit.row>
                        @endforeach

                        @foreach (['episode_count', 'duration'] as $key)
                            <x-edit.row :field="$key" :for="'edit-' . $key" :label="$this->fields[$key]->name" :help="$this->fields[$key]->helpText()" :is-changed="in_array($key, $this->changedKeys, true)" :needs-review="in_array($key, $this->waitingKeys, true)">
                                <x-edit.input id="edit-{{ $key }}" width="w-32" type="number" min="0" step="1" inputmode="numeric" placeholder="{{ $this->placeholders[$key] }}" wire:model.change="values.{{ $key }}" />
                            </x-edit.row>
                        @endforeach

                        <x-edit.row field="is_nsfw" for="edit-is_nsfw" :label="$this->fields['is_nsfw']->name" :help="$this->fields['is_nsfw']->helpText()" :is-changed="in_array('is_nsfw', $this->changedKeys, true)" :needs-review="in_array('is_nsfw', $this->waitingKeys, true)">
                            <input id="edit-is_nsfw" type="checkbox" class="form-checkbox shrink-0 w-4 h-4 text-tint rounded-sm shadow-xs cursor-pointer focus:border-tint focus:ring-tint" wire:model.live="values.is_nsfw">
                        </x-edit.row>
                    </div>
                </div>

                @foreach (\App\Livewire\Anime\EditForm::RELATION_CARDS as $cardKey => $cardFields)
                    <div wire:key="relation-card-{{ $cardKey }}">
                        <h2 class="mb-3 pl-1 text-lg font-bold">{{ $this->relationCardNames[$cardKey] }}</h2>

                        <div class="bg-secondary rounded-xl">
                            @foreach ($cardFields as $key)
                                <x-edit.row :field="$key" :for="'edit-' . $key" :label="$this->fields[$key]->name" :help="$this->fields[$key]->helpText()" :is-changed="in_array($key, $this->changedKeys, true)" :needs-review="in_array($key, $this->waitingKeys, true)" :is-stacked="true">
                                    <x-edit.relation-list
                                        :key="$key"
                                        :entries="$values[$key]"
                                        :names="$this->listNames[$key]"
                                        :matches="$this->listMatches[$key]"
                                        :placeholder="$this->placeholders[$key]"
                                        :new-name="$key === 'tags' ? $this->newTagName : null"
                                    />

                                    @foreach ($errors->get('values.' . $key . '.*') as $messages)
                                        <p class="text-sm text-red-600">{{ $messages[0] }}</p>
                                    @endforeach
                                </x-edit.row>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </section>

            {{-- Schedule --}}
            <section class="mb-8 lg:[&:not([data-selected])]:hidden" data-edit-section-panel="schedule" @if ($section === 'schedule') data-selected @endif>
                <h2 class="mb-3 pl-1 text-lg font-bold">{{ $this->sectionNames['schedule'] }}</h2>

                <div class="bg-secondary rounded-xl">
                    @foreach (['started_at', 'ended_at'] as $key)
                        <x-edit.row :field="$key" :for="'edit-' . $key" :label="$this->fields[$key]->name" :help="$this->fields[$key]->helpText()" :is-changed="in_array($key, $this->changedKeys, true)" :needs-review="in_array($key, $this->waitingKeys, true)">
                            <x-edit.input id="edit-{{ $key }}" width="w-auto" type="date" wire:model.change="values.{{ $key }}" />
                        </x-edit.row>
                    @endforeach

                    <x-edit.row field="air_time" for="edit-air_time" :label="$this->fields['air_time']->name" :help="$this->fields['air_time']->helpText()" :is-changed="in_array('air_time', $this->changedKeys, true)" :needs-review="in_array('air_time', $this->waitingKeys, true)">
                        <x-edit.input id="edit-air_time" width="w-auto" type="time" wire:model.change="values.air_time" />
                    </x-edit.row>

                    @foreach (['air_day', 'air_season'] as $key)
                        <x-edit.row :field="$key" :for="'edit-' . $key" :label="$this->fields[$key]->name" :help="$this->fields[$key]->helpText()" :is-changed="in_array($key, $this->changedKeys, true)" :needs-review="in_array($key, $this->waitingKeys, true)">
                            <x-edit.select id="edit-{{ $key }}" :value="$this->options[$key][$values[$key]] ?? __('None')" wire:model.live="values.{{ $key }}">
                                <option value="">{{ __('None') }}</option>

                                @foreach ($this->options[$key] as $optionValue => $optionName)
                                    <option value="{{ $optionValue }}">{{ $optionName }}</option>
                                @endforeach
                            </x-edit.select>
                        </x-edit.row>
                    @endforeach
                </div>
            </section>

            {{-- Links --}}
            <section class="mb-8 lg:[&:not([data-selected])]:hidden" data-edit-section-panel="links" @if ($section === 'links') data-selected @endif>
                <h2 class="mb-3 pl-1 text-lg font-bold">{{ $this->sectionNames['links'] }}</h2>

                <div class="bg-secondary rounded-xl">
                    <x-edit.row field="slug" for="edit-slug" :label="$this->fields['slug']->name" :help="$this->fields['slug']->helpText()" :is-changed="in_array('slug', $this->changedKeys, true)" :needs-review="in_array('slug', $this->waitingKeys, true)" :is-stacked="true">
                        <div class="flex items-center min-w-0">
                            <span class="shrink-0 text-secondary">{{ str(route('anime.index'))->after('://') }}/</span>
                            <x-edit.input id="edit-slug" align="left" placeholder="{{ $this->placeholders['slug'] }}" wire:model.blur="values.slug" />
                        </div>
                    </x-edit.row>

                    <x-edit.row field="video_url" for="edit-video_url" :label="$this->fields['video_url']->name" :help="$this->fields['video_url']->helpText()" :is-changed="in_array('video_url', $this->changedKeys, true)" :needs-review="in_array('video_url', $this->waitingKeys, true)" :is-stacked="true">
                        <x-edit.input id="edit-video_url" align="left" type="url" placeholder="{{ $this->placeholders['video_url'] }}" wire:model.blur="values.video_url" />
                    </x-edit.row>
                </div>

                <div class="mt-6 bg-secondary rounded-xl">
                    <x-edit.row field="external_urls" for="edit-external_urls" :label="$this->fields['external_urls']->name" :help="$this->fields['external_urls']->helpText()" :is-changed="in_array('external_urls', $this->changedKeys, true)" :needs-review="in_array('external_urls', $this->waitingKeys, true)" :is-stacked="true">
                        <div class="flex flex-col">
                            @foreach ($values['external_urls'] as $index => $link)
                                <div class="flex items-center gap-3 pt-2 pb-2 [&+&]:border-t [&+&]:border-primary" wire:key="link-{{ $index }}-{{ md5($link) }}">
                                    <div class="flex-1 min-w-0">
                                        <p class="truncate">{{ $this->linkNames[$index] }}</p>
                                        <p class="text-sm text-secondary truncate" title="{{ $link }}">{{ preg_replace('/^www\./', '', (string) parse_url($link, PHP_URL_HOST)) . rawurldecode((string) parse_url($link, PHP_URL_PATH)) }}</p>
                                    </div>

                                    <button type="button" class="shrink-0 text-red-500 cursor-pointer" wire:click="removeLink({{ $index }})" title="{{ __('Remove') }}" aria-label="{{ __('Remove') }}">
                                        @svg('xmark_circle', 'fill-current', ['width' => 18])
                                    </button>
                                </div>
                            @endforeach

                            <div class="flex items-center gap-3 min-h-11 border-t border-primary">
                                <x-edit.input id="edit-external_urls" align="left" type="url" placeholder="https://example.com" wire:model="newLink" wire:keydown.enter.prevent="addLink" />
                                <button type="button" class="shrink-0 text-sm text-tint cursor-pointer hover:underline" wire:click="addLink">{{ __('Add') }}</button>
                            </div>

                            <x-input-error for="newLink" />

                            @foreach ($errors->get('values.external_urls.*') as $messages)
                                <p class="text-sm text-red-600">{{ $messages[0] }}</p>
                            @endforeach
                        </div>
                    </x-edit.row>
                </div>
            </section>

            {{-- Other Services --}}
            <section class="mb-8 lg:[&:not([data-selected])]:hidden" data-edit-section-panel="services" @if ($section === 'services') data-selected @endif>
                <h2 class="mb-3 pl-1 text-lg font-bold">{{ $this->sectionNames['services'] }}</h2>

                <div class="bg-secondary rounded-xl">
                    <button type="button" class="flex items-center justify-between gap-4 w-full min-h-11 pl-4 pr-4 text-sm text-left text-secondary cursor-pointer lg:hidden" wire:click="$toggle('isServicesExpanded')">
                        <span>{{ __('IDs on MyAnimeList, AniDB, AniList and other services') }}</span>
                        <span class="text-tint">{{ $isServicesExpanded ? __('Hide') : __('Show') }}</span>
                    </button>

                    <div @class(['lg:block', 'hidden' => !$isServicesExpanded && !$this->sectionStates['services']['hasError'], 'border-t border-primary lg:border-t-0' => $isServicesExpanded])>
                        @foreach (\App\Livewire\Anime\EditForm::SECTIONS['services'] as $key)
                            <x-edit.row :field="$key" :for="'edit-' . $key" :label="$this->fields[$key]->name" :help="$this->fields[$key]->helpText()" :is-changed="in_array($key, $this->changedKeys, true)" :needs-review="in_array($key, $this->waitingKeys, true)" :is-stacked="true">
                                <div class="flex items-center min-w-0">
                                    @isset(\App\Livewire\Anime\EditForm::SERVICE_LINKS[$key])
                                        <span class="shrink-0 text-secondary">{{ \App\Livewire\Anime\EditForm::SERVICE_LINKS[$key] }}</span>
                                    @endisset

                                    @if (in_array($key, $this->numericKeys, true))
                                        <x-edit.input id="edit-{{ $key }}" align="left" type="number" min="1" step="1" inputmode="numeric" placeholder="{{ $this->placeholders[$key] }}" wire:model.blur="values.{{ $key }}" />
                                    @else
                                        <x-edit.input id="edit-{{ $key }}" align="left" placeholder="{{ $this->placeholders[$key] }}" wire:model.blur="values.{{ $key }}" />
                                    @endif
                                </div>
                            </x-edit.row>
                        @endforeach
                    </div>
                </div>
            </section>

            <section class="flex flex-col gap-8 mb-8 lg:[&:not([data-selected])]:hidden" data-edit-section-panel="related" wire:key="section-related" @if ($section === 'related') data-selected @endif>
                @island(name: 'relations', lazy: true, always: true)
                @placeholder
                <x-edit.loading-card :title="$this->fields['relations']->name" />
                @endplaceholder
                <x-edit.row-list-section key="relations" />
                @endisland
            </section>

            <section class="flex flex-col gap-8 mb-8 lg:[&:not([data-selected])]:hidden" data-edit-section-panel="people" wire:key="section-people" @if ($section === 'people') data-selected @endif>
                @island(name: 'cast', lazy: true, always: true)
                @placeholder
                <x-edit.loading-card :title="$this->fields['cast']->name" />
                @endplaceholder
                <x-edit.row-list-section key="cast" />
                @endisland

                @island(name: 'staff', lazy: true, always: true)
                @placeholder
                <x-edit.loading-card :title="$this->fields['staff']->name" />
                @endplaceholder
                <x-edit.row-list-section key="staff" />
                @endisland
            </section>

            <section class="flex flex-col gap-8 mb-8 lg:[&:not([data-selected])]:hidden" data-edit-section-panel="songs" wire:key="section-songs" @if ($section === 'songs') data-selected @endif>
                @island(name: 'songs', lazy: true, always: true)
                @placeholder
                <x-edit.loading-card :title="$this->fields['songs']->name" />
                @endplaceholder
                <x-edit.row-list-section key="songs" />
                @endisland
            </section>

            <section class="flex flex-col gap-8 mb-8 lg:[&:not([data-selected])]:hidden" data-edit-section-panel="videos" wire:key="section-videos" @if ($section === 'videos') data-selected @endif>
                @island(name: 'videos', lazy: true, always: true)
                @placeholder
                <x-edit.loading-card :title="$this->fields['videos']->name" />
                @endplaceholder
                <x-edit.row-list-section key="videos" />
                @endisland
            </section>

            <section class="flex flex-col gap-8 mb-8 lg:[&:not([data-selected])]:hidden" data-edit-section-panel="images" wire:key="section-images" @if ($section === 'images') data-selected @endif>
                @island(name: 'images', lazy: true, always: true)
                @placeholder
                <x-edit.loading-card :title="$this->sectionNames['images']" />
                @endplaceholder
                @foreach (\App\Livewire\Anime\EditForm::IMAGE_COLLECTIONS as $collection)
                    <div wire:key="image-list-{{ $collection }}">
                        <h2 class="mb-3 pl-1 text-lg font-bold">{{ $this->fields['media.' . $collection]->name }}</h2>

                        <x-edit.image-list
                            :collection="$collection"
                            :images="$this->currentImages[$collection]"
                            :uploads="array_map(fn ($upload) => $upload->temporaryUrl(), $imageUploads[$collection] ?? [])"
                            :removals="$imageRemovals[$collection] ?? []"
                            :is-single="$this->fields['media.' . $collection]->isSingleImage()"
                            :editing-uuid="($editingImage['collection'] ?? null) === $collection ? $editingImage['uuid'] : null"
                            :is-changed="in_array('media.' . $collection, $this->changedKeys, true) || in_array('media.' . $collection . '_order', $this->changedKeys, true)"
                            :needs-review="in_array('media.' . $collection, $this->waitingKeys, true)"
                        />
                    </div>
                @endforeach

                <x-edit.image-details
                    :image="$this->currentImages[$editingImage['collection'] ?? ''][$editingImage['uuid'] ?? ''] ?? null"
                    :collection="$editingImage['collection'] ?? null"
                    :draft="$imageDraft"
                />
                @endisland
            </section>
        </div>
    </div>

    <div class="sticky bottom-0 z-10 pt-8 pb-4">
        <x-edge-blur edge="bottom" height="100%" plateau="calc(100% - 2rem)" />

        <div class="group/change-bar relative flex flex-wrap items-center gap-3 pl-4 pr-4">
            @island(name: 'change-bar', always: true)
            <p class="min-w-0 truncate" @if (!empty($this->changedKeys)) data-edit-has-changes @endif>
                <span class="font-semibold">{{ trans_choice('{0} No changes|{1} 1 change|[2,*] :count changes', $this->changeCount) }}</span>
                <span class="text-secondary">{{ implode(', ', $this->changedNames) }}</span>
            </p>
            @endisland

            <div class="flex items-center gap-4 ml-auto">
                <button type="button" class="hidden text-sm text-tint cursor-pointer hover:underline group-has-[[data-edit-has-changes]]/change-bar:inline" wire:click="discard">{{ __('Discard') }}</button>

                <button
                    type="button"
                    class="pt-2 pb-2 pl-4 pr-4 bg-tertiary text-sm text-primary font-semibold rounded-lg cursor-pointer group-has-[[data-edit-has-changes]]/change-bar:bg-tint group-has-[[data-edit-has-changes]]/change-bar:btn-text-tinted group-has-[[data-edit-has-changes]]/change-bar:hover:bg-tint-800"
                    wire:click="review"
                    wire:loading.attr="disabled"
                >
                    {{ __('Review Changes') }}
                </button>
            </div>
        </div>
    </div>

    <x-dialog-modal model="isReviewing" maxWidth="md">
        <x-slot:title>
            {{ __('Review Changes') }}
        </x-slot:title>

        <x-slot:content>
            <div class="flex flex-col pt-2 pb-4 pl-4 pr-4">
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
                                @elseif (in_array($change['key'], \App\Livewire\Anime\EditForm::ROW_FIELDS, true))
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
</div>
