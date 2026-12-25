<div data-unsaved-changes="{{ $this->changeCount > 0 ? 'true' : 'false' }}">
    <div class="flex flex-col gap-6 pl-4 pr-4 lg:flex-row lg:items-start">
        <nav class="hidden sticky top-26 z-10 shrink-0 flex-col gap-1 w-64 pt-2 pb-2 pl-2 pr-2 bg-secondary rounded-xl lg:flex">
            @island(name: 'section-list', always: true)
            @include('livewire.edit.partials.section-list')
            @endisland
        </nav>

        <div class="flex-1 min-w-0">
            {{-- General --}}
            <section class="flex flex-col gap-8 mb-8 scroll-mt-26" data-edit-section-panel="general">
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
                        <x-edit.row field="original_title" for="edit-original_title" :label="$this->fields['original_title']->name" :help="$this->fields['original_title']->helpText()" :is-changed="in_array('original_title', $this->changedKeys, true)" :needs-review="in_array('original_title', $this->waitingKeys, true)" :is-stacked="true">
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
                        @include('livewire.edit.partials.detail-rows')
                    </div>
                </div>

                @if (in_array('parent_id', $this::SECTIONS['general'], true))
                    <div>
                        <h2 class="mb-3 pl-1 text-lg font-bold">{{ $this->fields['parent_id']->name }}</h2>

                        <div class="bg-secondary rounded-xl">
                            <x-edit.row field="parent_id" for="edit-parent_id" :label="$this->fields['parent_id']->name" :help="$this->fields['parent_id']->helpText()" :is-changed="in_array('parent_id', $this->changedKeys, true)" :needs-review="in_array('parent_id', $this->waitingKeys, true)" :is-stacked="true">
                                <x-edit.title-picker
                                    id="edit-parent_id"
                                    model="searches.parent_id"
                                    :matches="$this->parentMatches"
                                    :picked="$this->pickedParent"
                                    :limit="1"
                                    :placeholder="__('Search for the game')"
                                    :empty-text="__('Not an edition of another game.')"
                                    toggle-action="pickParent"
                                    remove-action="clearParent"
                                />
                            </x-edit.row>
                        </div>
                    </div>
                @endif

                @foreach ($this->entry->exists ? $this::RELATION_CARDS : [] as $cardKey => $cardFields)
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
            <section class="mb-8 scroll-mt-26" data-edit-section-panel="schedule">
                <h2 class="mb-3 pl-1 text-lg font-bold">{{ $this->sectionNames['schedule'] }}</h2>

                <div class="bg-secondary rounded-xl">
                    @foreach ($this::SECTIONS['schedule'] as $key)
                        <x-edit.row :field="$key" :for="'edit-' . $key" :label="$this->fields[$key]->name" :help="$this->fields[$key]->helpText()" :is-changed="in_array($key, $this->changedKeys, true)" :needs-review="in_array($key, $this->waitingKeys, true)">
                            @if (array_key_exists($key, $this->options))
                                <x-edit.select id="edit-{{ $key }}" :value="$this->options[$key][$values[$key]] ?? __('None')" wire:model.live="values.{{ $key }}">
                                    <option value="">{{ __('None') }}</option>

                                    @foreach ($this->options[$key] as $optionValue => $optionName)
                                        <option value="{{ $optionValue }}">{{ $optionName }}</option>
                                    @endforeach
                                </x-edit.select>
                            @elseif (in_array($key, $this->timeKeys, true))
                                <x-edit.input id="edit-{{ $key }}" width="w-auto" type="time" wire:model.change="values.{{ $key }}" />
                            @else
                                <x-edit.input id="edit-{{ $key }}" width="w-auto" type="date" wire:model.change="values.{{ $key }}" />
                            @endif
                        </x-edit.row>
                    @endforeach
                </div>
            </section>

            {{-- Links --}}
            <section class="mb-8 scroll-mt-26" data-edit-section-panel="links">
                <h2 class="mb-3 pl-1 text-lg font-bold">{{ $this->sectionNames['links'] }}</h2>

                <div class="bg-secondary rounded-xl">
                    <x-edit.row field="slug" for="edit-slug" :label="$this->fields['slug']->name" :help="$this->fields['slug']->helpText()" :is-changed="in_array('slug', $this->changedKeys, true)" :needs-review="in_array('slug', $this->waitingKeys, true)" :is-stacked="true">
                        <div class="flex items-center min-w-0">
                            <span class="shrink-0 text-secondary">{{ $this->slugPrefix }}</span>
                            <x-edit.input id="edit-slug" align="left" placeholder="{{ $this->placeholders['slug'] }}" wire:model.blur="values.slug" />
                        </div>
                    </x-edit.row>

                    @if (in_array('video_url', $this::SECTIONS['links'], true))
                        <x-edit.row field="video_url" for="edit-video_url" :label="$this->fields['video_url']->name" :help="$this->fields['video_url']->helpText()" :is-changed="in_array('video_url', $this->changedKeys, true)" :needs-review="in_array('video_url', $this->waitingKeys, true)" :is-stacked="true">
                            <x-edit.input id="edit-video_url" align="left" type="url" placeholder="{{ $this->placeholders['video_url'] }}" wire:model.blur="values.video_url" />
                        </x-edit.row>
                    @endif
                </div>

                @php
                    $linksKey = $this::LINKS_FIELD;
                @endphp

                <div class="mt-6 bg-secondary rounded-xl">
                    <x-edit.row :field="$linksKey" :for="'edit-' . $linksKey" :label="$this->fields[$linksKey]->name" :help="$this->fields[$linksKey]->helpText()" :is-changed="in_array($linksKey, $this->changedKeys, true)" :needs-review="in_array($linksKey, $this->waitingKeys, true)" :is-stacked="true">
                        <div class="flex flex-col">
                            @foreach ($values[$linksKey] as $index => $link)
                                <div class="flex items-center gap-3 pt-2 pb-2 [&+&]:border-t [&+&]:border-primary" wire:key="link-{{ $index }}-{{ md5($link) }}">
                                    <div class="flex-1 min-w-0">
                                        <p class="break-words">{{ $this->linkNames[$index] }}</p>
                                        <p class="text-sm text-secondary break-all">{{ preg_replace('/^www\./', '', (string) parse_url($link, PHP_URL_HOST)) . rawurldecode((string) parse_url($link, PHP_URL_PATH)) }}</p>
                                    </div>

                                    <button type="button" class="shrink-0 text-red-500 cursor-pointer" wire:click="removeLink({{ $index }})" title="{{ __('Remove') }}" aria-label="{{ __('Remove') }}">
                                        @svg('xmark_circle', 'fill-current', ['width' => 18])
                                    </button>
                                </div>
                            @endforeach

                            <div class="flex items-center gap-3 min-h-11 border-t border-primary">
                                <x-edit.input id="edit-{{ $linksKey }}" align="left" type="url" placeholder="https://example.com" wire:model="newLink" wire:keydown.enter.prevent="addLink" />
                                <button type="button" class="shrink-0 text-sm text-tint cursor-pointer hover:underline" wire:click="addLink">{{ __('Add') }}</button>
                            </div>

                            <x-input-error for="newLink" />

                            @foreach ($errors->get('values.' . $linksKey . '.*') as $messages)
                                <p class="text-sm text-red-600">{{ $messages[0] }}</p>
                            @endforeach
                        </div>
                    </x-edit.row>
                </div>
            </section>

            {{-- Other Services --}}
            <section class="mb-8 scroll-mt-26" data-edit-section-panel="services">
                <h2 class="mb-3 pl-1 text-lg font-bold">{{ $this->sectionNames['services'] }}</h2>

                <div class="bg-secondary rounded-xl">
                    <button type="button" class="flex items-center justify-between gap-4 w-full min-h-11 pl-4 pr-4 text-sm text-left text-secondary cursor-pointer lg:hidden" wire:click="$toggle('isServicesExpanded')">
                        <span>{{ match (true) {
                            $entry instanceof \App\Models\Game => __('IDs on IGDB and VNDB'),
                            $entry instanceof \App\Models\LiveAction => __('IDs on IMDb, TMDB and Wikidata'),
                            default => __('IDs on MyAnimeList, AniDB, AniList and other services'),
                        } }}</span>
                        <span class="text-tint">{{ $isServicesExpanded ? __('Hide') : __('Show') }}</span>
                    </button>

                    <div @class(['lg:block', 'hidden' => !$isServicesExpanded && !$this->sectionStates['services']['hasError'], 'border-t border-primary lg:border-t-0' => $isServicesExpanded])>
                        @foreach ($this::SECTIONS['services'] as $key)
                            <x-edit.row :field="$key" :for="'edit-' . $key" :label="$this->fields[$key]->name" :help="$this->fields[$key]->helpText()" :is-changed="in_array($key, $this->changedKeys, true)" :needs-review="in_array($key, $this->waitingKeys, true)" :is-stacked="true">
                                <div class="flex items-center min-w-0">
                                    @isset($this::SERVICE_LINKS[$key])
                                        <span class="shrink-0 text-secondary">{{ $this::SERVICE_LINKS[$key] }}</span>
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

            @if (array_key_exists('seasons', $this->sectionNames))
                <section class="mb-8 scroll-mt-26" data-edit-section-panel="seasons" wire:key="section-seasons">
                    @island(name: 'seasons', always: true)
                    @include('livewire.edit.partials.children')
                    @endisland
                </section>
            @endif

            @if (array_key_exists('volumes', $this->sectionNames))
                <section class="mb-8 scroll-mt-26" data-edit-section-panel="volumes" wire:key="section-volumes">
                    @island(name: 'volumes', always: true)
                    @include('livewire.edit.partials.children')
                    @endisland
                </section>
            @endif

            @if (array_key_exists('gameplay', $this->sectionNames))
                <section class="flex flex-col gap-8 mb-8 scroll-mt-26" data-edit-section-panel="gameplay" wire:key="section-gameplay">
                    @island(name: 'platforms', defer: true, always: true)
                    @placeholder
                    <x-edit.loading-card :title="$this->fields['platforms']->name" />
                    @endplaceholder
                    <x-edit.row-list-section key="platforms" />
                    @endisland

                    @island(name: 'game_modes', defer: true, always: true)
                    @placeholder
                    <x-edit.loading-card :title="$this->fields['game_modes']->name" />
                    @endplaceholder
                    <x-edit.row-list-section key="game_modes" />
                    @endisland

                    @island(name: 'player_perspectives', defer: true, always: true)
                    @placeholder
                    <x-edit.loading-card :title="$this->fields['player_perspectives']->name" />
                    @endplaceholder
                    <x-edit.row-list-section key="player_perspectives" />
                    @endisland
                </section>
            @endif

            @if (array_key_exists('publishers', $this->sectionNames))
                <section class="flex flex-col gap-8 mb-8 scroll-mt-26" data-edit-section-panel="publishers" wire:key="section-publishers">
                    @island(name: 'publishers', defer: true, always: true)
                    @placeholder
                    <x-edit.loading-card :title="$this->fields['publications']->name" />
                    @endplaceholder
                    <x-edit.row-list-section key="publications" />
                    @endisland
                </section>
            @endif

            @if (array_key_exists('related', $this->sectionNames))
                <section class="flex flex-col gap-8 mb-8 scroll-mt-26" data-edit-section-panel="related" wire:key="section-related">
                    @island(name: 'relations', defer: true, always: true)
                    @placeholder
                    <x-edit.loading-card :title="$this->fields['relations']->name" />
                    @endplaceholder
                    <x-edit.row-list-section key="relations" />
                    @endisland
                </section>
            @endif

            @if (array_key_exists('people', $this->sectionNames))
                <section class="flex flex-col gap-8 mb-8 scroll-mt-26" data-edit-section-panel="people" wire:key="section-people">
                    @island(name: 'cast', defer: true, always: true)
                    @placeholder
                    <x-edit.loading-card :title="$this->fields['cast']->name" />
                    @endplaceholder
                    <x-edit.row-list-section key="cast" />
                    @endisland

                    @island(name: 'staff', defer: true, always: true)
                    @placeholder
                    <x-edit.loading-card :title="$this->fields['staff']->name" />
                    @endplaceholder
                    <x-edit.row-list-section key="staff" />
                    @endisland
                </section>
            @endif

            @if (array_key_exists('songs', $this->sectionNames))
                <section class="flex flex-col gap-8 mb-8 scroll-mt-26" data-edit-section-panel="songs" wire:key="section-songs">
                    @island(name: 'songs', defer: true, always: true)
                    @placeholder
                    <x-edit.loading-card :title="$this->fields['songs']->name" />
                    @endplaceholder
                    <x-edit.row-list-section key="songs" />
                    @endisland
                </section>
            @endif

            @if (array_key_exists('videos', $this->sectionNames))
                <section class="flex flex-col gap-8 mb-8 scroll-mt-26" data-edit-section-panel="videos" wire:key="section-videos">
                    @island(name: 'videos', defer: true, always: true)
                    @placeholder
                    <x-edit.loading-card :title="$this->fields['videos']->name" />
                    @endplaceholder
                    <x-edit.row-list-section key="videos" />
                    @endisland
                </section>
            @endif

            @if (array_key_exists('watch', $this->sectionNames))
                <section class="flex flex-col gap-8 mb-8 scroll-mt-26" data-edit-section-panel="watch" wire:key="section-watch">
                    @island(name: 'watch', defer: true, always: true)
                    @placeholder
                    <x-edit.loading-card :title="$this->fields['watch_links']->name" />
                    @endplaceholder
                    <x-edit.row-list-section key="watch_links" />
                    @endisland
                </section>
            @endif

            @if (array_key_exists('images', $this->sectionNames))
                <section class="flex flex-col gap-8 mb-8 scroll-mt-26" data-edit-section-panel="images" wire:key="section-images">
                    @island(name: 'images', defer: true, always: true)
                    @placeholder
                    <x-edit.loading-card :title="$this->sectionNames['images']" />
                    @endplaceholder
                    @include('livewire.edit.partials.images')
                    @endisland
                </section>
            @endif
        </div>
    </div>

    <div class="sticky bottom-0 z-10 pt-8 pb-4">
        <x-edge-blur edge="bottom" height="100%" plateau="calc(100% - 2rem)" />

        <div class="group/change-bar relative flex flex-wrap items-center gap-3 pl-4 pr-4">
            @island(name: 'change-bar', always: true)
            <p class="font-semibold" @if (!empty($this->changedKeys)) data-edit-has-changes @endif>{{ trans_choice('{0} No changes|{1} 1 change|[2,*] :count changes', $this->changeCount) }}</p>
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

    @include('livewire.edit.partials.review-dialog')
</div>
