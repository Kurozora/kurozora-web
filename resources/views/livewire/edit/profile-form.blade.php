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
                @if (!empty($this->translatedAttributes()))
                    @include('livewire.edit.partials.translations', ['translationsHeading' => $this->translationsHeading()])
                @endif

                @php
                    $nameListKeys = array_values(array_filter($this::LIST_FIELDS, fn (string $key) => !str_ends_with($key, '_urls')));
                @endphp

                @if (!empty($this::NAME_FIELDS) || !empty($nameListKeys))
                    <div>
                        <h2 class="mb-3 pl-1 text-lg font-bold">{{ empty($this::NAME_FIELDS) ? __('Other Names') : __('Name') }}</h2>

                        <div class="bg-secondary rounded-xl">
                            @foreach ($this::NAME_FIELDS as $key)
                                <x-edit.row :field="$key" :for="'edit-' . $key" :label="$this->fields[$key]->name" :help="$this->fields[$key]->helpText()" :is-changed="in_array($key, $this->changedKeys, true)" :needs-review="in_array($key, $this->waitingKeys, true)" :is-stacked="true">
                                    <x-edit.input id="edit-{{ $key }}" align="left" placeholder="{{ $this->placeholders[$key] }}" wire:model.blur="values.{{ $key }}" />
                                </x-edit.row>
                            @endforeach

                            @foreach ($nameListKeys as $key)
                                <x-edit.row :field="$key" :for="'edit-' . $key" :label="$this->fields[$key]->name" :help="$this->fields[$key]->helpText()" :is-changed="in_array($key, $this->changedKeys, true)" :needs-review="in_array($key, $this->waitingKeys, true)" :is-stacked="true">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        @foreach ($values[$key] as $index => $item)
                                            <span class="inline-flex items-center gap-1 pt-1 pb-1 pl-2.5 pr-1.5 bg-tertiary text-sm rounded-md" wire:key="{{ $key }}-{{ $index }}-{{ md5($item) }}">
                                                {{ $item }}

                                                <button type="button" class="text-secondary cursor-pointer hover:text-primary" wire:click="removeListItem('{{ $key }}', {{ $index }})" title="{{ __('Remove') }}" aria-label="{{ __('Remove') }}">
                                                    @svg('xmark', 'fill-current', ['width' => 9])
                                                </button>
                                            </span>
                                        @endforeach

                                        <x-edit.input id="edit-{{ $key }}" width="w-40" align="left" class="pl-1 text-sm" placeholder="{{ __('Another name') }}" wire:model="newListItems.{{ $key }}" wire:keydown.enter.prevent="addListItem('{{ $key }}')" />
                                    </div>

                                    <x-input-error :for="'newListItems.' . $key" />
                                </x-edit.row>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if (!empty($this::LONG_TEXT_FIELDS))
                    <div>
                        <h2 class="mb-3 pl-1 text-lg font-bold">{{ $this->longTextHeading() }}</h2>

                        <div class="bg-secondary rounded-xl overflow-hidden">
                            @foreach ($this::LONG_TEXT_FIELDS as $key)
                                <x-edit.row :field="$key" :for="'edit-' . $key" :label="$this->fields[$key]->name" :help="$this->fields[$key]->helpText()" :is-changed="in_array($key, $this->changedKeys, true)" :needs-review="in_array($key, $this->waitingKeys, true)" :is-stacked="true">
                                    @if ($key !== 'short_description')
                                        <textarea id="edit-{{ $key }}" class="w-full min-h-48 p-0 bg-transparent border-0 text-primary leading-relaxed shadow-none resize-y focus:ring-0 focus:outline-none placeholder:text-secondary" rows="10" placeholder="{{ $this->placeholders[$key] }}" wire:model.blur="values.{{ $key }}"></textarea>
                                    @else
                                        <x-edit.input id="edit-{{ $key }}" align="left" placeholder="{{ $this->placeholders[$key] }}" wire:model.blur="values.{{ $key }}" />
                                    @endif
                                </x-edit.row>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if (!empty($this->detailKeys))
                    <div>
                        <h2 class="mb-3 pl-1 text-lg font-bold">{{ __('Details') }}</h2>

                        <div class="bg-secondary rounded-xl">
                            @include('livewire.edit.partials.detail-rows')
                        </div>
                    </div>
                @endif

                @if (in_array('successor_id', $this::SECTIONS['general'], true))
                    <div>
                        <h2 class="mb-3 pl-1 text-lg font-bold">{{ $this->fields['successor_id']->name }}</h2>

                        <div class="bg-secondary rounded-xl">
                            <x-edit.row field="successor_id" for="edit-successor_id" :label="$this->fields['successor_id']->name" :help="$this->fields['successor_id']->helpText()" :is-changed="in_array('successor_id', $this->changedKeys, true)" :needs-review="in_array('successor_id', $this->waitingKeys, true)" :is-stacked="true">
                                <x-edit.title-picker
                                    id="edit-successor_id"
                                    model="searches.successor_id"
                                    :matches="$this->successorMatches"
                                    :picked="$this->pickedSuccessor"
                                    :limit="1"
                                    :placeholder="__('Search for the studio')"
                                    :empty-text="__('No successor.')"
                                    toggle-action="pickSuccessor"
                                    remove-action="clearSuccessor"
                                />
                            </x-edit.row>
                        </div>
                    </div>
                @endif
            </section>

            {{-- Artists --}}
            @if (array_key_exists('artists', $this->sectionNames))
                <section class="flex flex-col gap-8 mb-8 scroll-mt-26" data-edit-section-panel="artists" wire:key="section-artists">
                    @island(name: 'artists', defer: true, always: true)
                    @placeholder
                    <x-edit.loading-card :title="$this->fields['artists']->name" />
                    @endplaceholder
                    <x-edit.row-list-section key="artists" />
                    @endisland
                </section>
            @endif

            {{-- Synced Lyrics --}}
            @if (array_key_exists('synced_lyrics', $this->sectionNames))
                <section class="mb-8 scroll-mt-26" data-edit-section-panel="synced_lyrics">
                    @include('livewire.edit.partials.synced-lyrics')
                </section>
            @endif

            {{-- Links --}}
            @if (array_key_exists('links', $this->sectionNames))
            <section class="flex flex-col gap-6 mb-8 scroll-mt-26" data-edit-section-panel="links">
                @if (in_array('slug', $this::SECTIONS['links'] ?? [], true))
                <div>
                    <h2 class="mb-3 pl-1 text-lg font-bold">{{ $this->sectionNames['links'] }}</h2>

                    <div class="bg-secondary rounded-xl">
                        <x-edit.row field="slug" for="edit-slug" :label="$this->fields['slug']->name" :help="$this->fields['slug']->helpText()" :is-changed="in_array('slug', $this->changedKeys, true)" :needs-review="in_array('slug', $this->waitingKeys, true)" :is-stacked="true">
                            <div class="flex items-center min-w-0">
                                <span class="shrink-0 text-secondary">{{ $this->slugPrefix }}</span>
                                <x-edit.input id="edit-slug" align="left" placeholder="{{ $this->placeholders['slug'] }}" wire:model.blur="values.slug" />
                            </div>
                        </x-edit.row>
                    </div>
                </div>
                @endif

                @foreach (array_filter($this::LIST_FIELDS, fn (string $key) => str_ends_with($key, '_urls')) as $key)
                    <div class="bg-secondary rounded-xl" wire:key="links-{{ $key }}">
                        <x-edit.row :field="$key" :for="'edit-' . $key" :label="$this->fields[$key]->name" :help="$this->fields[$key]->helpText()" :is-changed="in_array($key, $this->changedKeys, true)" :needs-review="in_array($key, $this->waitingKeys, true)" :is-stacked="true">
                            <div class="flex flex-col">
                                @foreach ($values[$key] as $index => $link)
                                    <div class="flex items-center gap-3 pt-2 pb-2 [&+&]:border-t [&+&]:border-primary" wire:key="{{ $key }}-{{ $index }}-{{ md5($link) }}">
                                        <div class="flex-1 min-w-0">
                                            <p class="break-words">{{ $this->linkName($link) }}</p>
                                            <p class="text-sm text-secondary break-all">{{ preg_replace('/^www\./', '', (string) parse_url($link, PHP_URL_HOST)) . rawurldecode((string) parse_url($link, PHP_URL_PATH)) }}</p>
                                        </div>

                                        <button type="button" class="shrink-0 text-red-500 cursor-pointer" wire:click="removeListItem('{{ $key }}', {{ $index }})" title="{{ __('Remove') }}" aria-label="{{ __('Remove') }}">
                                            @svg('xmark_circle', 'fill-current', ['width' => 18])
                                        </button>
                                    </div>
                                @endforeach

                                <div class="flex items-center gap-3 min-h-11 border-t border-primary">
                                    <x-edit.input id="edit-{{ $key }}" align="left" type="url" placeholder="https://example.com" wire:model="newListItems.{{ $key }}" wire:keydown.enter.prevent="addListItem('{{ $key }}')" />
                                    <button type="button" class="shrink-0 text-sm text-tint cursor-pointer hover:underline" wire:click="addListItem('{{ $key }}')">{{ __('Add') }}</button>
                                </div>

                                <x-input-error :for="'newListItems.' . $key" />

                                @foreach ($errors->get('values.' . $key . '.*') as $messages)
                                    <p class="text-sm text-red-600">{{ $messages[0] }}</p>
                                @endforeach
                            </div>
                        </x-edit.row>
                    </div>
                @endforeach
            </section>
            @endif

            {{-- Other Services --}}
            @if (array_key_exists('services', $this->sectionNames))
            <section class="mb-8 scroll-mt-26" data-edit-section-panel="services">
                <h2 class="mb-3 pl-1 text-lg font-bold">{{ $this->sectionNames['services'] }}</h2>

                <div class="bg-secondary rounded-xl">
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
