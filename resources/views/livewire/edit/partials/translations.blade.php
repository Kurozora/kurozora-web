<div>
    <h2 class="mb-3 pl-1 text-lg font-bold">{{ $translationsHeading ?? __('Title & Description') }}</h2>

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
            @foreach (array_diff($this->translatedAttributes(), $this::LONG_TRANSLATED_ATTRIBUTES) as $attribute)
                <x-edit.row :field="'translations.' . $localeKey . '.' . $attribute" :for="'edit-' . $localeKey . '-' . $attribute" :label="$this->fields['translations.*.' . $attribute]->name" :help="$this->fields['translations.*.' . $attribute]->helpText()" :is-changed="in_array('translations.' . $localeKey . '.' . $attribute, $this->changedKeys, true)" :needs-review="in_array('translations.' . $localeKey . '.' . $attribute, $this->waitingKeys, true)" :is-stacked="true">
                    <x-edit.input id="edit-{{ $localeKey }}-{{ $attribute }}" align="left" placeholder="{{ $this->placeholders['translations.' . $localeKey . '.' . $attribute] }}" wire:model.blur="values.translations.{{ $localeKey }}.{{ $attribute }}" />
                </x-edit.row>
            @endforeach

            @foreach (array_intersect($this::LONG_TRANSLATED_ATTRIBUTES, $this->translatedAttributes()) as $attribute)
                <x-edit.row :field="'translations.' . $localeKey . '.' . $attribute" :for="'edit-' . $localeKey . '-' . $attribute" :label="$this->fields['translations.*.' . $attribute]->name" :help="$this->fields['translations.*.' . $attribute]->helpText()" :is-changed="in_array('translations.' . $localeKey . '.' . $attribute, $this->changedKeys, true)" :needs-review="in_array('translations.' . $localeKey . '.' . $attribute, $this->waitingKeys, true)" :is-stacked="true">
                    <textarea id="edit-{{ $localeKey }}-{{ $attribute }}" class="w-full min-h-48 p-0 bg-transparent border-0 text-primary leading-relaxed shadow-none resize-y focus:ring-0 focus:outline-none placeholder:text-secondary" rows="10" placeholder="{{ $this->placeholders['translations.' . $localeKey . '.' . $attribute] }}" wire:model.blur="values.translations.{{ $localeKey }}.{{ $attribute }}"></textarea>
                </x-edit.row>
            @endforeach

            @if (in_array($localeKey, $this->addedLocales, true))
                <x-settings.separator />

                <x-settings.action-row variant="destructive" wire:click="removeLanguage('{{ $localeKey }}')">
                    {{ __('Remove :x', ['x' => $this->languages[$localeKey] ?? $localeKey]) }}
                </x-settings.action-row>
            @endif
        </div>
    @endforeach
</div>
