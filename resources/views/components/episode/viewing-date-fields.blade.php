@props(['model'])

<label class="flex items-center gap-2 text-sm">
    <input type="radio" class="form-radio text-tint" value="date" x-model="{{ $model }}.when">
    {{ __('On a date') }}
</label>

<div class="flex flex-wrap gap-2">
    <x-input
        type="date"
        class="flex-grow disabled:bg-gray-200 disabled:border-gray-300 disabled:text-gray-400 disabled:cursor-default"
        :title="__('Date')"
        x-model="{{ $model }}.date"
        x-bind:max="localToday()"
        x-bind:disabled="{{ $model }}.when !== 'date'"
    />

    <x-input
        type="time"
        class="disabled:bg-gray-200 disabled:border-gray-300 disabled:text-gray-400 disabled:cursor-default"
        :title="__('Time (optional)')"
        x-model="{{ $model }}.time"
        x-bind:disabled="{{ $model }}.when !== 'date'"
    />
</div>

<label class="flex items-center gap-2 text-sm">
    <input type="radio" class="form-radio text-tint" value="unknown" x-model="{{ $model }}.when">
    {{ __('I don’t remember the date') }}
</label>
