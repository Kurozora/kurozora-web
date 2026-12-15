<div>
    <div class="flex flex-col gap-6 pl-4 pr-4 lg:flex-row lg:items-start">
        <nav class="hidden sticky top-26 z-10 shrink-0 flex-col gap-1 w-64 pt-2 pb-2 pl-2 pr-2 bg-secondary rounded-xl lg:flex">
            @island(name: 'section-list', always: true)
            @include('livewire.edit.partials.section-list')
            @endisland
        </nav>

        <div class="flex-1 min-w-0">
            {{-- General --}}
            <section class="flex flex-col gap-8 mb-8 lg:[&:not([data-selected])]:hidden" data-edit-section-panel="general" @if ($section === 'general') data-selected @endif>
                @include('livewire.edit.partials.translations')

                <div>
                    <h2 class="mb-3 pl-1 text-lg font-bold">{{ __('Details') }}</h2>

                    <div class="bg-secondary rounded-xl">
                        @foreach ($this::SECTIONS['general'] as $key)
                            @include('livewire.edit.partials.field-row', ['key' => $key])
                        @endforeach
                    </div>
                </div>
            </section>

            {{-- Columns in their own sections --}}
            @foreach (['schedule', 'services'] as $sectionKey)
                @if (!empty($this::SECTIONS[$sectionKey] ?? []))
                    <section class="mb-8 lg:[&:not([data-selected])]:hidden" data-edit-section-panel="{{ $sectionKey }}" wire:key="section-{{ $sectionKey }}" @if ($section === $sectionKey) data-selected @endif>
                        <h2 class="mb-3 pl-1 text-lg font-bold">{{ $this->sectionNames[$sectionKey] }}</h2>

                        <div class="bg-secondary rounded-xl">
                            @foreach ($this::SECTIONS[$sectionKey] as $key)
                                @include('livewire.edit.partials.field-row', ['key' => $key])
                            @endforeach
                        </div>
                    </section>
                @endif
            @endforeach

            {{-- Children --}}
            @if (array_key_exists('children', $this->sectionNames))
                <section class="mb-8 lg:[&:not([data-selected])]:hidden" data-edit-section-panel="children" wire:key="section-children" @if ($section === 'children') data-selected @endif>
                    @island(name: 'children', always: true)
                    @include('livewire.edit.partials.children')
                    @endisland
                </section>
            @endif

            {{-- Images --}}
            @if (array_key_exists('images', $this->sectionNames))
                <section class="flex flex-col gap-8 mb-8 lg:[&:not([data-selected])]:hidden" data-edit-section-panel="images" wire:key="section-images" @if ($section === 'images') data-selected @endif>
                    @island(name: 'images', lazy: true, always: true)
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

    @include('livewire.edit.partials.review-dialog')
</div>
