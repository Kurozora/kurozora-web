<div wire:init="loadSection">
    <x-settings.select-row
        image="time-zone"
        :title="__('Time Zone')"
        :value="$state['timezone']"
        wire:model="state.timezone"
        wire:change="updatePreferredTimezone"
    >
        @foreach ($this->timezones as $key => $timezone)
            <option value="{{ $key }}" @selected($key == $state['timezone'])>{{ $timezone }}</option>
        @endforeach
    </x-settings.select-row>

    <x-input-error class="pb-2 pl-4 pr-4" for="timezone" />
</div>
