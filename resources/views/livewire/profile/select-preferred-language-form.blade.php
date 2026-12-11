<div wire:init="loadSection">
    <x-settings.select-row
        image="translation"
        :title="__('Language')"
        :value="$this->selectedLanguageName"
        wire:model="state.language"
        wire:change="updatePreferredLanguage"
    >
        @foreach ($this->languages as $language)
            <option value="{{ $language->code }}" @selected($language->code == $state['language'])>{{ $language->name }}</option>
        @endforeach
    </x-settings.select-row>

    <x-input-error class="pb-2 pl-4 pr-4" for="language" />
</div>
