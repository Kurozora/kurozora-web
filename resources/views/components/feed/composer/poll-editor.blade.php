<template x-if="poll !== null">
    <div class="flex flex-col gap-2 max-w-prose p-3 border border-primary rounded-lg" role="group" aria-label="{{ __('Poll') }}">
        @for ($index = 0; $index < \App\Models\PostPoll::MAX_OPTIONS; $index++)
            @php($optionLabel = $index < \App\Models\PostPoll::MIN_OPTIONS ? __('Option :x', ['x' => $index + 1]) : __('Option :x (optional)', ['x' => $index + 1]))

            <x-input
                class="w-full"
                type="text"
                maxlength="{{ \App\Models\PostPollOption::MAX_LENGTH }}"
                placeholder="{{ $optionLabel }}"
                aria-label="{{ $optionLabel }}"
                x-model="poll.options[{{ $index }}]"
            />
        @endfor

        <div class="flex items-center justify-between gap-2">
            <x-select width="w-auto" aria-label="{{ __('Poll length') }}" x-model.number="poll.duration">
                @foreach (\App\Models\PostPoll::DURATIONS as $minutes)
                    <option value="{{ $minutes }}">{{ \Carbon\CarbonInterval::minutes($minutes)->cascade()->forHumans(['skip' => 'week']) }}</option>
                @endforeach
            </x-select>

            <x-outlined-button x-on:click="togglePoll()">{{ __('Remove Poll') }}</x-outlined-button>
        </div>

        <p class="h-4 text-xs text-red-500" role="alert" x-text="hasDuplicates(poll) ? {{ Js::from(__('Each option needs to be different.')) }} : ''"></p>
    </div>
</template>
