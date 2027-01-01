@php
    $lengthUnits = [
        ['label' => __('Days'), 'minutes' => 1440, 'most' => intdiv(\App\Models\PostPoll::MAX_DURATION, 1440)],
        ['label' => __('Hours'), 'minutes' => 60, 'most' => 23],
        ['label' => __('Minutes'), 'minutes' => 1, 'most' => 59],
    ];
@endphp

<template x-if="poll !== null">
    <div class="flex flex-col max-w-prose border border-primary rounded-2xl" role="group" aria-label="{{ __('Poll') }}">
        <div class="flex flex-col gap-3 p-3">
            @for ($index = 0; $index < \App\Models\PostPoll::MAX_OPTIONS; $index++)
                @php($optionLabel = $index < \App\Models\PostPoll::MIN_OPTIONS ? __('Option :x', ['x' => $index + 1]) : __('Option :x (optional)', ['x' => $index + 1]))

                <div
                    class="flex items-center gap-2 h-10"
                    @if ($index >= \App\Models\PostPoll::MIN_OPTIONS)
                        style="display: none;"
                        x-show="poll.shown > {{ $index }}"
                    @endif
                >
                    <button
                        type="button"
                        class="flex items-center justify-center w-10 h-10 shrink-0 bg-secondary rounded-lg hover:bg-tertiary"
                        title="{{ __('Search titles, songs and people') }}"
                        aria-haspopup="dialog"
                        x-bind:aria-label="poll.subjects[{{ $index }}]?.title ?? {{ Js::from(__('Search titles, songs and people')) }}"
                        x-on:contextmenu.prevent
                        x-on:click="pressPollImage({{ $index }}, $event.currentTarget)"
                    >
                        <span class="text-tint" x-show="poll.subjects[{{ $index }}] === null">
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

                    <div class="flex items-center flex-1 min-w-0 h-10 pl-3 pr-3 bg-secondary border border-primary rounded-lg" style="display: none;" x-show="poll.subjects[{{ $index }}] !== null">
                        <span class="grow truncate" x-text="poll.subjects[{{ $index }}]?.title"></span>
                    </div>

                    <div class="flex items-center justify-center w-8 shrink-0">
                        @if ($index === 0)
                            <x-circle-button type="button" title="{{ __('Remove Poll') }}" aria-label="{{ __('Remove Poll') }}" x-on:click="togglePoll()">
                                @svg('xmark', 'fill-current', ['width' => '12', 'aria-hidden' => 'true'])
                            </x-circle-button>
                        @elseif ($index < \App\Models\PostPoll::MAX_OPTIONS - 1)
                            <x-circle-button type="button" title="{{ __('Add an Option') }}" aria-label="{{ __('Add an Option') }}" x-show="poll.shown === {{ $index + 1 }}" x-on:click="poll.shown++">
                                @svg('plus', 'fill-current', ['width' => '14', 'aria-hidden' => 'true'])
                            </x-circle-button>
                        @endif
                    </div>
                </div>
            @endfor

            <p class="h-4 text-xs text-red-500" role="alert" x-text="hasDuplicates(poll) ? {{ Js::from(__('Each option needs to be different.')) }} : ''"></p>
        </div>

        <div class="flex flex-col gap-2 p-3 border-t border-primary" role="group" aria-label="{{ __('Poll length') }}">
            <p class="font-semibold">{{ __('Poll length') }}</p>

            <div class="flex gap-2">
                @foreach ($lengthUnits as $unit)
                    <label class="flex flex-col flex-1 gap-1 min-w-0 text-sm text-secondary">
                        {{ $unit['label'] }}

                        <x-select
                            x-bind:disabled="poll.closesWith !== null"
                            x-effect="$el.value = pollLengthPart({{ $unit['minutes'] }})"
                            x-on:change="setPollLengthPart({{ $unit['minutes'] }}, Number($el.value)); $el.value = pollLengthPart({{ $unit['minutes'] }})"
                        >
                            @for ($amount = 0; $amount <= $unit['most']; $amount++)
                                <option value="{{ $amount }}">{{ $amount }}</option>
                            @endfor
                        </x-select>
                    </label>
                @endforeach
            </div>

            <div class="flex items-center justify-between gap-2 h-8">
                <button type="button" class="min-w-0 text-sm font-semibold text-tint truncate" aria-haspopup="dialog" x-on:click="showPollReleases($event.currentTarget)" x-text="poll.closesWith?.closing ?? {{ Js::from(__('When an Episode or Title Comes Out…')) }}"></button>

                <x-circle-button type="button" class="shrink-0" title="{{ __('Remove') }}" aria-label="{{ __('Remove') }}" style="display: none;" x-show="poll.closesWith !== null" x-on:click="poll.closesWith = null">
                    @svg('xmark', 'fill-current', ['width' => '12', 'aria-hidden' => 'true'])
                </x-circle-button>
            </div>
        </div>
    </div>
</template>
