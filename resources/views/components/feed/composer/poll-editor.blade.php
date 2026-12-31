<template x-if="poll !== null">
    <div class="flex flex-col gap-2 max-w-prose p-3 border border-primary rounded-lg" role="group" aria-label="{{ __('Poll') }}">
        @for ($index = 0; $index < \App\Models\PostPoll::MAX_OPTIONS; $index++)
            @php($optionLabel = $index < \App\Models\PostPoll::MIN_OPTIONS ? __('Option :x', ['x' => $index + 1]) : __('Option :x (optional)', ['x' => $index + 1]))

            <div class="flex items-center gap-2 h-10">
                <button
                    type="button"
                    class="flex items-center justify-center w-10 h-10 shrink-0 bg-secondary rounded-lg hover:bg-tertiary"
                    title="{{ __('Search titles, songs and people') }}"
                    aria-label="{{ __('Search titles, songs and people') }}"
                    aria-haspopup="dialog"
                    x-on:contextmenu.prevent
                    x-on:click="showPollSubjects({{ $index }}, $event.currentTarget)"
                >
                    <span x-show="poll.subjects[{{ $index }}] === null">
                        @svg('magnifyingglass', 'fill-current', ['width' => '14', 'aria-hidden' => 'true'])
                    </span>

                    <template x-if="poll.subjects[{{ $index }}]?.type === 'Manga'">
                        <x-book-cover class="pointer-events-none" style="width: 1.75rem; height: 2.5rem;">
                            <img class="h-full w-full object-cover" alt="" x-bind:src="poll.subjects[{{ $index }}]?.image">
                        </x-book-cover>
                    </template>

                    <template x-if="poll.subjects[{{ $index }}]?.type === 'LiveAction'">
                        <x-film-cover class="pointer-events-none" style="width: 1.75rem; height: 2.5rem;">
                            <img class="h-full w-full object-cover" alt="" x-bind:src="poll.subjects[{{ $index }}]?.image">
                        </x-film-cover>
                    </template>

                    <template x-if="poll.subjects[{{ $index }}] !== null && !['Manga', 'LiveAction'].includes(poll.subjects[{{ $index }}].type)">
                        <img
                            class="object-cover pointer-events-none"
                            alt=""
                            x-bind:src="poll.subjects[{{ $index }}]?.image"
                            x-bind:style="pollImageStyle(poll.subjects[{{ $index }}]?.type)"
                        >
                    </template>
                </button>

                <x-input
                    class="flex-1 min-w-0 h-10"
                    type="text"
                    maxlength="{{ \App\Models\PostPollOption::MAX_LENGTH }}"
                    placeholder="{{ $optionLabel }}"
                    aria-label="{{ $optionLabel }}"
                    x-show="poll.subjects[{{ $index }}] === null"
                    x-model="poll.options[{{ $index }}]"
                />

                <div class="flex items-center gap-2 flex-1 min-w-0 h-10 pl-3 pr-2 bg-secondary rounded-lg" style="display: none;" x-show="poll.subjects[{{ $index }}] !== null">
                    <span class="grow truncate" x-text="poll.subjects[{{ $index }}]?.title"></span>

                    <button type="button" class="flex items-center justify-center w-6 h-6 shrink-0 text-secondary hover:text-primary" title="{{ __('Remove') }}" aria-label="{{ __('Remove') }}" x-on:click="pickPollSubject({{ $index }}, null)">
                        @svg('xmark', 'fill-current', ['width' => '12', 'aria-hidden' => 'true'])
                    </button>
                </div>
            </div>
        @endfor

        <div class="flex items-center justify-between gap-2">
            <x-select
                width="min-w-0"
                aria-label="{{ __('Poll length') }}"
                x-effect="poll.closesWith; poll.duration; $nextTick(() => { $el.value = poll?.closesWith ? 'release' : poll?.duration })"
                x-on:change="setPollLength($el)"
            >
                @foreach (\App\Models\PostPoll::DURATIONS as $minutes)
                    <option value="{{ $minutes }}">{{ \Carbon\CarbonInterval::minutes($minutes)->cascade()->forHumans(['skip' => 'week']) }}</option>
                @endforeach

                <template x-if="poll.closesWith">
                    <option value="release" x-text="poll.closesWith?.closing"></option>
                </template>

                <option value="choose">{{ __('When an Episode or Title Comes Out…') }}</option>
            </x-select>

            <x-button type="button" variant="secondary" class="shrink-0" x-on:click="togglePoll()">{{ __('Remove Poll') }}</x-button>
        </div>

        <p class="h-4 text-xs text-red-500" role="alert" x-text="hasDuplicates(poll) ? {{ Js::from(__('Each option needs to be different.')) }} : ''"></p>
    </div>
</template>
