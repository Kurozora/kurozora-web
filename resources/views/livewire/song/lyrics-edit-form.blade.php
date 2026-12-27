@php
    $buttonClass = 'text-tint cursor-pointer hover:underline disabled:text-secondary disabled:no-underline disabled:cursor-default';
    $roundButtonClass = 'inline-flex items-center justify-center w-9 h-9 rounded-full bg-tertiary text-primary cursor-pointer disabled:text-secondary disabled:cursor-default';
    $fieldBaseClass = 'form-input pt-1.5 pb-1.5 pl-2 pr-2 bg-primary text-primary text-sm border-primary rounded-md shadow-xs focus:border-tint focus:ring-tint placeholder:text-secondary';
    $fieldClass = $fieldBaseClass . ' w-full';
    $optionClass = 'flex flex-col w-full pt-2 pb-2 pl-4 pr-4 text-left cursor-pointer hover:bg-tertiary';
    $labels = [
        'line' => __('Line :number'),
        'noLine' => __('No Line Selected'),
        'singer' => __('Singer :number'),
        'none' => __('None'),
        'play' => __('Play'),
        'pause' => __('Pause'),
        'saved' => __('Draft saved'),
        'readOnly' => __('Read Only'),
        'savedAt' => __('You have lyrics for this song that weren’t sent, saved :time.'),
        'searching' => __('Searching…'),
        'noResults' => __('No songs found.'),
        'searchFailed' => __('Apple Music couldn’t be searched. Try again.'),
        'musicLoading' => __('Apple Music is still loading. Try again in a moment.'),
        'notLinked' => __('No Apple Music song is linked.'),
        'noFile' => __('No file picked.'),
        'fileUnplayable' => __('This file can’t be played in your browser.'),
        'previewOnly' => __('Apple Music is playing a 30-second preview, which can’t be timed. Connect an Apple Music subscription, or use a file.'),
        'versionMismatch' => __('The file is :file long and the Apple Music song is :song. They may be different versions.'),
        'noLanguage' => __('Pick the language the lyrics are in.'),
        'noLines' => __('Add at least one line.'),
        'noText' => __('Line :number has no text.'),
        'halfTimed' => __('Line :number needs both a start and an end.'),
        'endsBeforeStart' => __('Line :number ends before it starts.'),
        'wordOutside' => __('A word in line :number is outside the line’s time.'),
        'wordNotSynced' => __('Line :number has words that aren’t synced yet.'),
        'pastEnd' => __('Line :number goes past the end of the song.'),
        'overlaps' => __('Line :number overlaps the line before it for the same singer.'),
        'tooShort' => __('Line :number is shorter than 0.3 seconds.'),
        'tooFast' => __('Line :number is hard to read in the time it’s shown.'),
        'notSynced' => __('Line :number isn’t synced yet.'),
        'wordsDropped' => __('Line :number lost its word timing when its text changed.'),
        'allGood' => __('No problems found.'),
        'badTime' => __('Enter a time like 1:23.456.'),
        'noGaps' => __('No gaps of :time or shorter.'),
        'findEmpty' => __('Type the text to find.'),
        'findFound' => __('Found in line :number.'),
        'findNoMatch' => __('No matches.'),
        'replacedOne' => __('Replaced 1 match.'),
        'replacedMany' => __('Replaced :count matches.'),
        'calibrateListen' => __('Tap with each high click.'),
        'calibrateResult' => __('Your taps land :ms ms after the clicks.'),
        'calibrateEarly' => __('Your taps land :ms ms before the clicks, so the offset stays at 0 ms.'),
        'calibrateFailed' => __('Too few taps matched the clicks. Press Start to try again.'),
        'fileReading' => __('Reading the file…'),
        'wordTimed' => __('Synced word by word'),
        'wordsRemoved' => __('Word timing removed'),
        'wordDetail' => __('Word :number: :start to :end'),
        'timelineNeedsFile' => __('The timeline shows the waveform of a file from your device. Apple Music songs can’t be read.'),
        'timelineNoFile' => __('Choose an audio file to see its waveform and drag line edges on it.'),
        'timelineReading' => __('Reading the audio…'),
        'timelineFailed' => __('This file’s waveform couldn’t be read.'),
        'differentLineCount' => __('Those lyrics have :count lines and these have :current. Copying needs the same number.'),
        'trackTranslation' => __('Translation (:language)'),
        'trackRomanization' => __('Romanization (:language)'),
        'selectedLines' => __(':count Lines Selected'),
        'jumpToPart' => __('Jump to Part'),
    ];
@endphp

<div class="flex flex-col gap-6 pl-4 pr-4 pb-10">
    <div
        class="flex flex-col gap-6"
        wire:ignore
        data-lyrics-editor
        data-apple-music-id="{{ $this->entry->am_id }}"
    >
        <script type="application/json" data-lyrics-editor-labels>@json($labels)</script>

        {{-- Toolbar --}}
        <div class="flex flex-wrap items-center gap-x-5 gap-y-3 text-sm">
            <button type="button" class="{{ $buttonClass }}" data-lyrics-editor-action="start">{{ __('Start From') }}</button>

            <x-select id="lyrics-editor-language" class="text-sm" width="w-auto" data-lyrics-editor-language aria-label="{{ __('Language') }}">
                <option value="">{{ __('Language') }}</option>

                @foreach ($this->lyricsLanguages as $code => $name)
                    <option value="{{ $code }}">{{ $name }}</option>
                @endforeach
            </x-select>

            <x-select id="lyrics-editor-jump" class="text-sm" width="w-auto" data-lyrics-editor-jump aria-label="{{ __('Jump to Part') }}">
                <option value="">{{ __('Jump to Part') }}</option>

                @foreach ($this->songParts as $value => $name)
                    <option value="{{ $value }}">{{ $name }}</option>
                @endforeach
            </x-select>

            <span class="grow"></span>

            <span class="inline-grid text-secondary">
                <span class="col-start-1 row-start-1 invisible">{{ __('Draft saved') }}</span>
                <span class="col-start-1 row-start-1 invisible">{{ __('Read Only') }}</span>
                <span class="col-start-1 row-start-1" data-lyrics-editor-saved></span>
            </span>

            <button type="button" class="{{ $buttonClass }}" data-lyrics-editor-action="undo" disabled>{{ __('Undo') }}</button>
            <button type="button" class="{{ $buttonClass }}" data-lyrics-editor-action="redo" disabled>{{ __('Redo') }}</button>
            <button type="button" class="{{ $buttonClass }}" data-lyrics-editor-action="find">{{ __('Find and Replace') }}</button>
            <button type="button" class="{{ $buttonClass }}" data-lyrics-editor-action="shift-times">{{ __('Shift Times') }}</button>
            <button type="button" class="{{ $buttonClass }}" data-lyrics-editor-action="close-gaps">{{ __('Close Gaps') }}</button>
            <button type="button" class="{{ $buttonClass }}" data-lyrics-editor-action="copy-times">{{ __('Copy Times') }}</button>
            <button type="button" class="{{ $buttonClass }}" data-lyrics-editor-action="preview">{{ __('Preview') }}</button>
            <button type="button" class="pt-2 pb-2 pl-4 pr-4 bg-tint btn-text-tinted font-semibold rounded-lg cursor-pointer hover:bg-tint-800 disabled:bg-gray-200 disabled:text-gray-400 disabled:cursor-default" data-lyrics-editor-action="review" disabled>{{ __('Review Changes') }}</button>
        </div>

        {{-- Audio --}}
        <section class="flex flex-col gap-3 pt-3 pb-3 pl-4 pr-4 bg-secondary rounded-xl">
            <div class="flex flex-wrap items-center gap-x-4 gap-y-3">
                <x-segmented-control class="w-64" :label="__('Audio')" :options="['apple-music' => __('Apple Music'), 'file' => __('Your File')]" selected="apple-music" variant="primary" data-lyrics-editor-source />

                <div class="flex flex-1 items-center gap-3 min-w-0 min-h-11 text-sm" data-lyrics-editor-source-panel="apple-music">
                    <span class="relative shrink-0 w-10 h-10 bg-tertiary rounded-md overflow-hidden">
                        <img class="w-full h-full object-cover" alt="" data-lyrics-editor-track-artwork hidden>
                        <span class="absolute inset-0"></span>
                    </span>

                    <span class="flex flex-col min-w-0">
                        <span class="truncate" data-lyrics-editor-track-name></span>
                        <span class="truncate text-secondary" data-lyrics-editor-track-detail></span>
                    </span>

                    <span class="grow"></span>

                    <button type="button" class="shrink-0 {{ $buttonClass }}" data-music-connect data-music-disconnected>{{ __('Connect Apple Music') }}</button>
                    <span class="shrink-0 text-secondary" data-music-connected hidden>{{ __('Connected') }}</span>
                    <button type="button" class="shrink-0 {{ $buttonClass }}" data-lyrics-editor-action="search">{{ __('Search Apple Music') }}</button>
                </div>

                <div class="flex flex-1 items-center gap-3 min-w-0 min-h-11 text-sm" data-lyrics-editor-source-panel="file" hidden>
                    <span class="flex flex-col min-w-0">
                        <span class="truncate" data-lyrics-editor-file-name></span>
                        <span class="truncate text-secondary">{{ __('The file stays on your device and is never uploaded.') }}</span>
                    </span>

                    <span class="grow"></span>

                    <button type="button" class="shrink-0 {{ $buttonClass }}" data-lyrics-editor-action="pick-audio">{{ __('Choose File') }}</button>
                    <input type="file" class="hidden" accept="audio/*,.m4a,.mp3,.flac,.wav,.ogg,.opus,.aac" data-lyrics-editor-audio-input>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-x-4 gap-y-2 text-sm">
                <div class="flex items-center gap-2">
                    <button type="button" class="{{ $roundButtonClass }}" data-lyrics-editor-action="previous" title="{{ __('Previous Line') }}" aria-label="{{ __('Previous Line') }}">
                        @svg('chevron_backward', 'fill-current', ['width' => 12])
                    </button>

                    <button type="button" class="inline-grid w-11 h-11 rounded-full bg-tertiary text-primary cursor-pointer disabled:text-secondary disabled:cursor-default" style="place-items: center" data-lyrics-editor-action="toggle" aria-label="{{ __('Play') }}" disabled>
                        <span class="col-start-1 row-start-1" data-lyrics-editor-play-icon>@svg('play_fill', 'fill-current', ['width' => 18])</span>
                        <span class="col-start-1 row-start-1 invisible" data-lyrics-editor-pause-icon>@svg('pause_fill', 'fill-current', ['width' => 18])</span>
                    </button>

                    <button type="button" class="{{ $roundButtonClass }}" data-lyrics-editor-action="next" title="{{ __('Next Line') }}" aria-label="{{ __('Next Line') }}">
                        @svg('chevron_forward', 'fill-current', ['width' => 12])
                    </button>
                </div>

                <span class="tabular-nums whitespace-nowrap"><span data-lyrics-editor-position>0:00.000</span> <span class="text-secondary">/ <span data-lyrics-editor-duration>0:00.000</span></span></span>

                <input type="range" class="flex-1 min-w-40" style="accent-color: var(--tint-color)" min="0" max="0" step="10" value="0" data-lyrics-editor-seek aria-label="{{ __('Position') }}" disabled>

                <label class="flex items-center gap-2">
                    <span class="text-secondary">{{ __('Speed') }}</span>
                    <x-select class="text-sm" width="w-auto" data-lyrics-editor-rate disabled>
                        <option value="1">1×</option>
                        <option value="0.75">0.75×</option>
                        <option value="0.5">0.5×</option>
                    </x-select>
                </label>

                <label class="flex items-center gap-2" title="{{ __('Subtracted from every tap to make up for headphone delay.') }}">
                    <span class="text-secondary whitespace-nowrap">{{ __('Tap Offset') }}</span>
                    <input type="text" inputmode="numeric" class="{{ $fieldBaseClass }} w-20 text-right" value="0" maxlength="4" autocomplete="off" data-lyrics-editor-tap-offset aria-label="{{ __('Tap Offset') }}">
                    <span class="text-secondary">{{ __('ms') }}</span>
                </label>

                <button type="button" class="{{ $buttonClass }} whitespace-nowrap" data-lyrics-editor-action="calibrate">{{ __('Calibrate') }}</button>
            </div>

            <p class="min-h-5 text-sm text-secondary" data-lyrics-editor-audio-note></p>
        </section>

        {{-- Edit Box --}}
        <section class="flex flex-col gap-3 pt-3 pb-3 pl-4 pr-4 bg-secondary rounded-xl">
            <div class="flex items-center gap-3 text-sm">
                <p class="font-semibold" data-lyrics-editor-line-label>{{ __('No Line Selected') }}</p>

                <span class="grow"></span>

                <span class="inline-grid text-secondary">
                    <span class="col-start-1 row-start-1 invisible">{{ __('Synced word by word') }}</span>
                    <span class="col-start-1 row-start-1 invisible">{{ __('Word timing removed') }}</span>
                    <span class="col-start-1 row-start-1" data-lyrics-editor-word-note></span>
                </span>
            </div>

            <div class="flex flex-wrap gap-3">
                <label class="flex flex-col gap-1 text-xs text-secondary" style="flex: 1 1 7rem">
                    {{ __('Start') }}
                    <input type="text" class="{{ $fieldClass }} tabular-nums" placeholder="{{ __('Start') }}" autocomplete="off" spellcheck="false" data-lyrics-editor-field="begin">
                </label>

                <label class="flex flex-col gap-1 text-xs text-secondary" style="flex: 1 1 7rem">
                    {{ __('End') }}
                    <input type="text" class="{{ $fieldClass }} tabular-nums" placeholder="{{ __('End') }}" autocomplete="off" spellcheck="false" data-lyrics-editor-field="end">
                </label>

                <div class="flex flex-col gap-1 text-xs text-secondary" style="flex: 1 1 6rem">
                    {{ __('Duration') }}
                    <output class="flex items-center min-h-9 text-sm text-primary tabular-nums" data-lyrics-editor-field="duration"></output>
                </div>

                <label class="flex flex-col gap-1 text-xs text-secondary" style="flex: 1 1 9rem">
                    {{ __('Singer') }}
                    <x-select class="text-sm" data-lyrics-editor-field="agent">
                        <option value="">{{ __('None') }}</option>
                    </x-select>
                </label>

                <label class="flex flex-col gap-1 text-xs text-secondary" style="flex: 1 1 9rem">
                    {{ __('Part') }}
                    <x-select class="text-sm" data-lyrics-editor-field="songPart">
                        <option value="">{{ __('None') }}</option>

                        @foreach ($this->songParts as $part => $name)
                            <option value="{{ $part }}">{{ $name }}</option>
                        @endforeach
                    </x-select>
                </label>
            </div>

            <label class="flex flex-col gap-1 text-xs text-secondary">
                {{ __('Text') }}
                <input type="text" class="{{ $fieldClass }}" placeholder="{{ __('Text') }}" maxlength="1000" autocomplete="off" spellcheck="true" data-lyrics-editor-field="text">
            </label>

            <div class="flex flex-col gap-2 pt-3 border-t border-primary">
                <div class="flex flex-wrap items-center gap-x-5 gap-y-2 text-sm">
                    <x-segmented-control class="w-48" :label="__('Sync')" :options="['lines' => __('Lines'), 'words' => __('Words')]" selected="lines" variant="primary" data-lyrics-editor-mode />

                    <span class="text-secondary">{{ __('Split Into') }}</span>
                    <button type="button" class="{{ $buttonClass }}" data-lyrics-editor-action="split-spaces">{{ __('Spaces') }}</button>
                    <button type="button" class="{{ $buttonClass }}" data-lyrics-editor-action="split-words">{{ __('Words') }}</button>
                    <button type="button" class="{{ $buttonClass }}" data-lyrics-editor-action="split-characters">{{ __('Characters') }}</button>
                    <button type="button" class="{{ $buttonClass }}" data-lyrics-editor-action="clear-words">{{ __('Clear Words') }}</button>

                    <span class="grow"></span>

                    <button type="button" class="pt-1 pb-1 pl-4 pr-4 bg-tertiary text-primary font-semibold rounded-lg cursor-pointer select-none disabled:text-secondary disabled:cursor-default" style="touch-action: none" data-lyrics-editor-hold disabled>{{ __('Hold for Each Word') }}</button>
                </div>

                <div class="flex flex-wrap content-start gap-1 p-1 overflow-y-auto" style="height: 5.75rem" data-lyrics-editor-words>
                    <p class="text-sm text-secondary" data-lyrics-editor-words-empty>{{ __('Split the line to sync it word by word.') }}</p>
                </div>

                <div class="flex flex-wrap items-center gap-x-5 gap-y-2 min-h-5 text-sm">
                    <span class="shrink-0 truncate whitespace-nowrap tabular-nums" style="width: 15rem" data-lyrics-editor-word-detail></span>

                    <label class="flex items-center gap-2">
                        <input type="checkbox" class="rounded border-primary text-tint focus:ring-tint" data-lyrics-editor-word-background disabled>
                        {{ __('Background Vocal') }}
                    </label>

                    <button type="button" class="{{ $buttonClass }}" data-lyrics-editor-action="merge-word" disabled>{{ __('Join with Next Word') }}</button>
                    <button type="button" class="{{ $buttonClass }}" data-lyrics-editor-action="split-word" disabled>{{ __('Split Word') }}</button>
                </div>
            </div>

            <div class="flex flex-col gap-2 pt-3 border-t border-primary">
                <div class="flex flex-wrap items-center gap-x-3 gap-y-2 text-sm">
                    <span class="font-semibold">{{ __('Translations and Romanizations') }}</span>

                    <span class="grow"></span>

                    <select class="{{ $fieldBaseClass }}" style="width: 10rem" aria-label="{{ __('Kind') }}" data-lyrics-editor-track-kind>
                        <option value="translation">{{ __('Translation') }}</option>
                        <option value="transliteration">{{ __('Romanization') }}</option>
                    </select>

                    <select class="{{ $fieldBaseClass }}" style="width: 12rem" aria-label="{{ __('Language') }}" data-lyrics-editor-track-language>
                        @foreach ($this->lyricsLanguages as $code => $name)
                            <option value="{{ $code }}" @selected($code === 'en')>{{ $name }}</option>
                        @endforeach
                    </select>

                    <button type="button" class="{{ $buttonClass }}" data-lyrics-editor-action="add-track">{{ __('Add') }}</button>
                </div>

                <div class="flex flex-col gap-2 p-1 overflow-y-auto" style="height: 6rem" data-lyrics-editor-tracks>
                    <p class="text-sm text-secondary" data-lyrics-editor-tracks-empty>{{ __('Add a translation or romanization to type it line by line next to the original.') }}</p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-x-5 gap-y-2 text-sm">
                <button type="button" class="{{ $buttonClass }}" data-lyrics-editor-action="insert-before">{{ __('Insert Before') }}</button>
                <button type="button" class="{{ $buttonClass }}" data-lyrics-editor-action="insert-after">{{ __('Insert After') }}</button>
                <button type="button" class="{{ $buttonClass }}" data-lyrics-editor-action="split">{{ __('Split at Cursor') }}</button>
                <button type="button" class="{{ $buttonClass }}" data-lyrics-editor-action="merge">{{ __('Join with Next') }}</button>
                <span class="grow"></span>
                <button type="button" class="text-red-500 cursor-pointer hover:underline disabled:text-secondary disabled:no-underline disabled:cursor-default" data-lyrics-editor-action="delete">{{ __('Delete') }}</button>
            </div>
        </section>

        {{-- Lines --}}
        <section class="bg-secondary rounded-xl">
            <div class="flex items-center gap-x-2 pt-2 pb-2 pl-3 pr-3 border-b border-primary text-xs text-secondary" role="row">
                <span class="shrink-0" style="width: 2.5rem" role="columnheader">#</span>
                <span class="shrink-0" style="width: 5.75rem" role="columnheader">{{ __('Start') }}</span>
                <span class="shrink-0" style="width: 5.75rem" role="columnheader">{{ __('End') }}</span>
                <span class="hidden shrink-0 md:block" style="width: 4.5rem" role="columnheader">{{ __('Duration') }}</span>
                <span class="hidden shrink-0 md:block" style="width: 7rem" role="columnheader">{{ __('Singer') }}</span>
                <span class="hidden shrink-0 md:block" style="width: 6rem" role="columnheader">{{ __('Part') }}</span>
                <span class="flex-1 min-w-0" role="columnheader">{{ __('Text') }}</span>
                <span class="shrink-0" style="width: 1.25rem" role="columnheader"></span>
            </div>

            <div class="relative overflow-y-auto rounded-b-xl focus:outline-none" style="height: 26rem" tabindex="0" role="grid" aria-label="{{ __('Lines') }}" aria-multiselectable="true" data-lyrics-editor-rows>
                <div class="absolute inset-0 flex flex-col items-center justify-center gap-3 pl-6 pr-6 text-center" data-lyrics-editor-empty>
                    <p class="font-semibold">{{ __('Nothing to Sync Yet') }}</p>
                    <p class="text-sm text-secondary">{{ __('Start from the lyrics shown now, the song’s lyrics, pasted text, or a lyrics or subtitle file.') }}</p>
                    <button type="button" class="text-sm {{ $buttonClass }}" data-lyrics-editor-action="start">{{ __('Start From') }}</button>
                </div>
            </div>
        </section>

        {{-- Timeline --}}
        <section class="flex flex-col gap-2 pt-3 pb-3 pl-4 pr-4 bg-secondary rounded-xl">
            <div class="flex flex-wrap items-center gap-x-5 gap-y-2 text-sm">
                <x-segmented-control class="w-64" :label="__('Timeline')" :options="['waveform' => __('Waveform'), 'spectrogram' => __('Spectrogram')]" selected="waveform" variant="primary" data-lyrics-editor-timeline-mode />

                <button type="button" class="{{ $roundButtonClass }}" aria-label="{{ __('Zoom Out') }}" data-lyrics-editor-action="zoom-out" disabled>−</button>
                <button type="button" class="{{ $roundButtonClass }}" aria-label="{{ __('Zoom In') }}" data-lyrics-editor-action="zoom-in" disabled>+</button>

                <label class="flex items-center gap-2">
                    <input type="checkbox" class="rounded border-primary text-tint focus:ring-tint" data-lyrics-editor-snap disabled>
                    {{ __('Snap Taps to Onsets') }}
                </label>

                <span class="grow"></span>

                <span class="text-secondary">{{ __('Drag a line’s edges to retime it. Hold Control or Command and scroll to zoom.') }}</span>
            </div>

            <div class="relative bg-primary rounded-lg overflow-hidden" style="height: 9rem">
                <canvas class="absolute inset-0 w-full h-full" style="touch-action: none" data-lyrics-editor-timeline></canvas>

                <p class="absolute inset-0 flex items-center justify-center pl-6 pr-6 text-center text-sm text-secondary pointer-events-none" data-lyrics-editor-timeline-note></p>
            </div>

            <span class="hidden text-tint" data-timeline-color="tint"></span>
            <span class="hidden text-primary" data-timeline-color="primary"></span>
            <span class="hidden text-secondary" data-timeline-color="secondary"></span>
        </section>

        <div class="flex flex-col gap-6 lg:flex-row">
            {{-- Checks --}}
            <section class="flex-1 min-w-0">
                <h2 class="mb-3 pl-1 text-lg font-bold">{{ __('Checks') }}</h2>

                <ul class="h-48 m-0 pt-1 pb-1 pl-1 pr-1 bg-secondary rounded-xl overflow-y-auto text-sm" data-lyrics-editor-checks></ul>
            </section>

            {{-- Singers --}}
            <section class="flex-1 min-w-0">
                <h2 class="mb-3 pl-1 text-lg font-bold">{{ __('Singers') }}</h2>

                <div class="flex flex-col h-48 bg-secondary rounded-xl overflow-hidden">
                    <ul class="flex-1 m-0 pt-1 pb-1 overflow-y-auto" data-lyrics-editor-agents></ul>

                    <div class="flex items-center gap-3 pt-2 pb-2 pl-4 pr-4 border-t border-primary text-sm">
                        <input type="text" class="{{ $fieldBaseClass }} flex-1 min-w-0" placeholder="{{ __('Singer’s name') }}" maxlength="100" autocomplete="off" data-lyrics-editor-new-agent>
                        <button type="button" class="shrink-0 {{ $buttonClass }}" data-lyrics-editor-action="add-agent">{{ __('Add') }}</button>
                    </div>
                </div>
            </section>
        </div>

        <input type="file" class="hidden" accept=".ttml,.xml,.lrc,.srt,.ass,.ssa" data-lyrics-editor-import-input>

        {{-- Templates --}}
        <template data-lyrics-editor-row-template>
            <div class="flex items-center gap-x-2 min-h-9 pl-3 pr-3 border-b border-primary text-sm cursor-default select-none" role="row" aria-selected="false" data-lyrics-editor-row>
                <span class="shrink-0 tabular-nums text-secondary" style="width: 2.5rem" data-cell="number"></span>
                <span class="shrink-0 tabular-nums" style="width: 5.75rem" data-cell="begin"></span>
                <span class="shrink-0 tabular-nums" style="width: 5.75rem" data-cell="end"></span>
                <span class="hidden shrink-0 tabular-nums md:block" style="width: 4.5rem" data-cell="duration"></span>
                <span class="hidden shrink-0 truncate md:block" style="width: 7rem" data-cell="agent"></span>
                <span class="hidden shrink-0 truncate md:block" style="width: 6rem" data-cell="songPart"></span>
                <span class="flex-1 min-w-0 truncate" data-cell="text"></span>
                <span class="inline-grid shrink-0" style="width: 1.25rem; justify-items: end">
                    <span class="col-start-1 row-start-1 text-red-500 invisible" data-mark="error">@svg('exclamationmark_circle', 'fill-current', ['width' => 14])</span>
                    <span class="col-start-1 row-start-1 text-orange-500 invisible" data-mark="warning">@svg('exclamationmark_circle', 'fill-current', ['width' => 14])</span>
                </span>
            </div>
        </template>

        <template data-lyrics-editor-track-template>
            <div class="flex items-center gap-3" data-track>
                <label class="shrink-0 truncate text-sm text-secondary" style="width: 12rem" data-track-label></label>
                <input type="text" class="{{ $fieldClass }}" maxlength="500" spellcheck="true" data-track-input>
                <button type="button" class="shrink-0 {{ $buttonClass }} text-sm" data-track-remove>{{ __('Remove') }}</button>
            </div>
        </template>

        <template data-lyrics-editor-word-template>
            <button type="button" class="pt-1 pb-1 pl-2 pr-2 bg-primary text-sm rounded-md cursor-pointer" data-word-chip></button>
        </template>

        <template data-lyrics-editor-check-template>
            <li class="list-none">
                <button type="button" class="flex items-start gap-2 w-full pt-1.5 pb-1.5 pl-3 pr-3 text-left rounded-lg cursor-pointer hover:bg-tertiary">
                    <span class="inline-grid shrink-0 pt-0.5">
                        <span class="col-start-1 row-start-1 text-red-500 invisible" data-mark="error">@svg('exclamationmark_circle', 'fill-current', ['width' => 14])</span>
                        <span class="col-start-1 row-start-1 text-orange-500 invisible" data-mark="warning">@svg('exclamationmark_circle', 'fill-current', ['width' => 14])</span>
                        <span class="col-start-1 row-start-1 text-green-500 invisible" data-mark="ok">@svg('checkmark_circle', 'fill-current', ['width' => 14])</span>
                    </span>

                    <span data-check-message></span>
                </button>
            </li>
        </template>

        <template data-lyrics-editor-agent-template>
            <li class="flex items-center gap-3 min-h-11 ml-4 mr-4 border-b border-primary text-sm list-none">
                <input type="text" class="flex-1 min-w-0 p-0 bg-transparent border-0 text-primary shadow-none focus:ring-0 focus:outline-none placeholder:text-secondary" placeholder="{{ __('Singer’s name') }}" maxlength="100" autocomplete="off" data-agent-name>

                @if (!empty($this->artistChoices))
                    <x-select class="text-sm" width="w-auto" style="max-width: 9rem" :aria-label="__('Artist')" data-agent-artist>
                        <option value="">{{ __('No Artist') }}</option>
                        @foreach ($this->artistChoices as $index => $artistChoice)
                            <option value="{{ $index + 1 }}" data-artist-type="{{ $artistChoice['type'] }}" data-artist-name="{{ $artistChoice['name'] }}">{{ $artistChoice['label'] }}</option>
                        @endforeach
                    </x-select>
                @endif

                <x-select class="text-sm" width="w-auto" data-agent-type>
                    @foreach ($this->agentTypes as $type => $name)
                        <option value="{{ $type }}">{{ $name }}</option>
                    @endforeach
                </x-select>

                <button type="button" class="shrink-0 text-red-500 cursor-pointer hover:underline" data-agent-remove>{{ __('Remove') }}</button>
            </li>
        </template>

        <template data-lyrics-editor-result-template>
            <li class="list-none">
                <button type="button" class="flex items-center gap-3 w-full pt-2 pb-2 pl-4 pr-4 text-left cursor-pointer hover:bg-tertiary">
                    <span class="relative shrink-0 w-11 h-11 bg-tertiary rounded-md overflow-hidden">
                        <img class="w-full h-full object-cover" alt="" loading="lazy" data-result-artwork>
                        <span class="absolute inset-0"></span>
                    </span>

                    <span class="flex flex-col flex-1 min-w-0">
                        <span class="flex items-center gap-2 min-w-0">
                            <span class="truncate" data-result-name></span>
                            <span class="shrink-0 pl-1 pr-1 bg-tertiary text-xs text-secondary font-semibold rounded-sm" data-result-explicit hidden>E</span>
                        </span>
                        <span class="truncate text-sm text-secondary" data-result-detail></span>
                    </span>

                    <span class="shrink-0 text-sm text-secondary tabular-nums" data-result-duration></span>
                </button>
            </li>
        </template>

        {{-- Dialogs --}}
        <x-dialog-modal id="lyrics-editor-start" maxWidth="md">
            <x-slot:title>
                {{ __('Start From') }}
            </x-slot:title>

            <x-slot:description>
                {{ __('This replaces the lines you have now.') }}
            </x-slot:description>

            <x-slot:content>
                <ul class="flex flex-col m-0 pt-2 pb-2">
                    @foreach ($this->currentLyrics as $lyric)
                        <li class="list-none">
                            <button type="button" class="{{ $optionClass }}" data-lyrics-editor-start="shown" data-language="{{ $lyric->language }}">
                                <span>{{ __('Synced Lyrics') }}</span>
                                <span class="text-sm text-secondary">{{ $this->lyricsSummary($lyric) }}</span>
                            </button>
                        </li>
                    @endforeach

                    @foreach ($this->plainLyrics as $key => $name)
                        <li class="list-none">
                            <button type="button" class="{{ $optionClass }}" data-lyrics-editor-start="plain" data-key="{{ $key }}">
                                <span>{{ $name }}</span>
                                <span class="text-sm text-secondary">{{ __('One line per row, not synced yet') }}</span>
                            </button>
                        </li>
                    @endforeach

                    <li class="list-none">
                        <button type="button" class="{{ $optionClass }}" data-lyrics-editor-start="paste">
                            <span>{{ __('Pasted Text') }}</span>
                            <span class="text-sm text-secondary">{{ __('One line per row, not synced yet') }}</span>
                        </button>
                    </li>

                    <li class="list-none">
                        <button type="button" class="{{ $optionClass }}" data-lyrics-editor-start="file">
                            <span>{{ __('Lyrics or Subtitle File') }}</span>
                            <span class="text-sm text-secondary">{{ __('TTML, LRC, SRT or ASS, up to 1 MB. Karaoke tags in ASS files become word timing. Files other than TTML use the language picked above.') }}</span>
                        </button>
                    </li>
                </ul>

                <p class="min-h-5 pl-4 pr-4 pb-4 text-sm text-red-500" data-lyrics-editor-start-error></p>
            </x-slot:content>
        </x-dialog-modal>

        <x-dialog-modal id="lyrics-editor-copy" maxWidth="md">
            <x-slot:title>
                {{ __('Copy Times') }}
            </x-slot:title>

            <x-slot:description>
                {{ __('Copies the start and end of each line from shown lyrics with the same number of lines, like a romanization of the same song.') }}
            </x-slot:description>

            <x-slot:content>
                <ul class="flex flex-col m-0 pt-2 pb-2">
                    @foreach ($this->currentLyrics as $lyric)
                        <li class="list-none">
                            <button type="button" class="{{ $optionClass }}" data-lyrics-editor-copy-from data-language="{{ $lyric->language }}">
                                <span>{{ __('Synced Lyrics') }}</span>
                                <span class="text-sm text-secondary">{{ $this->lyricsSummary($lyric) }}</span>
                            </button>
                        </li>
                    @endforeach
                </ul>

                <p class="min-h-5 pl-4 pr-4 pb-4 text-sm text-red-500" data-lyrics-editor-copy-error></p>
            </x-slot:content>
        </x-dialog-modal>

        <x-dialog-modal id="lyrics-editor-paste" maxWidth="md">
            <x-slot:title>
                {{ __('Pasted Text') }}
            </x-slot:title>

            <x-slot:content>
                <div class="pt-2 pb-4 pl-4 pr-4">
                    <textarea class="{{ $fieldClass }} h-64 resize-none" placeholder="{{ __('Lyrics') }}" data-lyrics-editor-paste-text></textarea>
                </div>
            </x-slot:content>

            <x-slot:footer>
                <button type="button" class="pt-2 pb-2 pl-4 pr-4 bg-tint btn-text-tinted text-sm font-semibold rounded-lg cursor-pointer hover:bg-tint-800" data-lyrics-editor-action="use-pasted">{{ __('Use Text') }}</button>
            </x-slot:footer>
        </x-dialog-modal>

        <x-dialog-modal id="lyrics-editor-search" maxWidth="md">
            <x-slot:title>
                {{ __('Search Apple Music') }}
            </x-slot:title>

            <x-slot:description>
                {{ __('Pick the same version of the song, like the full or TV size.') }}
            </x-slot:description>

            <x-slot:content>
                <div class="flex flex-col gap-2 pt-2 pb-4">
                    <div class="pl-4 pr-4">
                        <input type="search" class="{{ $fieldClass }}" placeholder="{{ __('Song or Artist') }}" autocomplete="off" data-lyrics-editor-search-input>
                    </div>

                    <p class="min-h-5 pl-4 pr-4 text-sm text-secondary" data-lyrics-editor-search-status></p>

                    <ul class="h-80 m-0 overflow-y-auto" data-lyrics-editor-search-results></ul>
                </div>
            </x-slot:content>
        </x-dialog-modal>

        <x-dialog-modal id="lyrics-editor-shift" maxWidth="sm">
            <x-slot:title>
                {{ __('Shift Times') }}
            </x-slot:title>

            <x-slot:content>
                <div class="flex flex-col gap-4 pt-2 pb-4 pl-4 pr-4 text-sm">
                    <label class="flex flex-col gap-1 text-xs text-secondary">
                        {{ __('Amount') }}
                        <input type="text" class="{{ $fieldClass }} tabular-nums" value="0:00.000" autocomplete="off" spellcheck="false" data-lyrics-editor-shift-amount>
                    </label>

                    <x-segmented-control :label="__('Direction')" :options="['later' => __('Later'), 'earlier' => __('Earlier')]" selected="later" variant="secondary" data-lyrics-editor-shift-direction />

                    <x-segmented-control :label="__('Lines')" :options="['all' => __('All'), 'selected' => __('Selected'), 'onward' => __('Selected Onward')]" selected="all" variant="secondary" data-lyrics-editor-shift-lines />

                    <p class="min-h-5 text-red-500" data-lyrics-editor-shift-error></p>
                </div>
            </x-slot:content>

            <x-slot:footer>
                <button type="button" class="pt-2 pb-2 pl-4 pr-4 bg-tint btn-text-tinted text-sm font-semibold rounded-lg cursor-pointer hover:bg-tint-800" data-lyrics-editor-action="apply-shift">{{ __('Shift') }}</button>
            </x-slot:footer>
        </x-dialog-modal>

        <x-dialog-modal id="lyrics-editor-calibrate" maxWidth="sm">
            <x-slot:title>
                {{ __('Calibrate Taps') }}
            </x-slot:title>

            <x-slot:content>
                <div class="flex flex-col gap-4 pt-2 pb-4 pl-4 pr-4 text-sm">
                    <p class="text-secondary">{{ __('Put on the headphones you sync with and press Start. After four low clicks, tap along with the high clicks using the button below or the J key.') }}</p>

                    <button type="button" class="flex items-center justify-center h-24 bg-tertiary text-primary text-lg font-semibold rounded-xl cursor-pointer select-none disabled:text-secondary disabled:cursor-default" style="touch-action: none" data-lyrics-editor-calibrate-tap disabled>{{ __('Tap') }}</button>

                    <p class="min-h-10 text-secondary" data-lyrics-editor-calibrate-status></p>
                </div>
            </x-slot:content>

            <x-slot:footer>
                <div class="flex items-center justify-end gap-x-5 text-sm">
                    <button type="button" class="{{ $buttonClass }}" data-lyrics-editor-action="calibrate-start">{{ __('Start') }}</button>
                    <button type="button" class="pt-2 pb-2 pl-4 pr-4 bg-tint btn-text-tinted font-semibold rounded-lg cursor-pointer hover:bg-tint-800 disabled:bg-gray-200 disabled:text-gray-400 disabled:cursor-default" data-lyrics-editor-action="calibrate-use" disabled>{{ __('Use Result') }}</button>
                </div>
            </x-slot:footer>
        </x-dialog-modal>

        <x-dialog-modal id="lyrics-editor-find" maxWidth="sm">
            <x-slot:title>
                {{ __('Find and Replace') }}
            </x-slot:title>

            <x-slot:content>
                <div class="flex flex-col gap-4 pt-2 pb-4 pl-4 pr-4 text-sm">
                    <label class="flex flex-col gap-1 text-xs text-secondary">
                        {{ __('Find') }}
                        <input type="text" class="{{ $fieldClass }}" maxlength="200" autocomplete="off" spellcheck="false" data-lyrics-editor-find-query>
                    </label>

                    <label class="flex flex-col gap-1 text-xs text-secondary">
                        {{ __('Replace With') }}
                        <input type="text" class="{{ $fieldClass }}" maxlength="200" autocomplete="off" spellcheck="true" data-lyrics-editor-find-replacement>
                    </label>

                    <x-segmented-control :label="__('Search In')" :options="['lines' => __('Lyrics'), 'translations' => __('Translations'), 'transliterations' => __('Romanizations')]" selected="lines" variant="secondary" data-lyrics-editor-find-in />

                    <label class="flex items-center gap-2">
                        <input type="checkbox" class="rounded border-primary text-tint focus:ring-tint" data-lyrics-editor-find-case>
                        {{ __('Match Case') }}
                    </label>

                    <p class="min-h-5 text-secondary" data-lyrics-editor-find-status></p>
                </div>
            </x-slot:content>

            <x-slot:footer>
                <div class="flex flex-wrap items-center justify-end gap-x-5 gap-y-2 text-sm">
                    <button type="button" class="{{ $buttonClass }}" data-lyrics-editor-action="find-next">{{ __('Find Next') }}</button>
                    <button type="button" class="{{ $buttonClass }}" data-lyrics-editor-action="replace">{{ __('Replace') }}</button>
                    <button type="button" class="pt-2 pb-2 pl-4 pr-4 bg-tint btn-text-tinted font-semibold rounded-lg cursor-pointer hover:bg-tint-800 disabled:bg-gray-200 disabled:text-gray-400 disabled:cursor-default" data-lyrics-editor-action="replace-all">{{ __('Replace All') }}</button>
                </div>
            </x-slot:footer>
        </x-dialog-modal>

        <x-dialog-modal id="lyrics-editor-gaps" maxWidth="sm">
            <x-slot:title>
                {{ __('Close Gaps') }}
            </x-slot:title>

            <x-slot:content>
                <div class="flex flex-col gap-4 pt-2 pb-4 pl-4 pr-4 text-sm">
                    <p class="text-secondary">{{ __('Lines separated by a short gap meet, so each line lasts until the next one starts.') }}</p>

                    <label class="flex flex-col gap-1 text-xs text-secondary">
                        {{ __('Gaps Up To') }}
                        <input type="text" class="{{ $fieldClass }} tabular-nums" value="0:00.300" autocomplete="off" spellcheck="false" data-lyrics-editor-gaps-amount>
                    </label>

                    <x-segmented-control :label="__('Where Lines Meet')" :options="['end' => __('End Later'), 'middle' => __('Halfway'), 'start' => __('Start Earlier')]" selected="end" variant="secondary" data-lyrics-editor-gaps-meet />

                    <x-segmented-control :label="__('Lines')" :options="['all' => __('All'), 'selected' => __('Selected')]" selected="all" variant="secondary" data-lyrics-editor-gaps-lines />

                    <p class="min-h-5 text-red-500" data-lyrics-editor-gaps-error></p>
                </div>
            </x-slot:content>

            <x-slot:footer>
                <button type="button" class="pt-2 pb-2 pl-4 pr-4 bg-tint btn-text-tinted text-sm font-semibold rounded-lg cursor-pointer hover:bg-tint-800" data-lyrics-editor-action="apply-gaps">{{ __('Close Gaps') }}</button>
            </x-slot:footer>
        </x-dialog-modal>

        <x-dialog-modal id="lyrics-editor-restore" maxWidth="sm">
            <x-slot:title>
                {{ __('Continue Where You Left Off?') }}
            </x-slot:title>

            <x-slot:content>
                <p class="pt-2 pb-4 pl-4 pr-4 text-sm" data-lyrics-editor-restore-detail></p>
            </x-slot:content>

            <x-slot:footer>
                <div class="flex justify-end gap-3">
                    <button type="button" class="pt-2 pb-2 pl-4 pr-4 bg-tertiary text-sm text-primary font-semibold rounded-lg cursor-pointer" data-lyrics-editor-action="discard-draft">{{ __('Start Over') }}</button>
                    <button type="button" class="pt-2 pb-2 pl-4 pr-4 bg-tint btn-text-tinted text-sm font-semibold rounded-lg cursor-pointer hover:bg-tint-800" data-lyrics-editor-action="restore-draft">{{ __('Continue') }}</button>
                </div>
            </x-slot:footer>
        </x-dialog-modal>

        @include('livewire.song.partials.lyrics-shortcuts')
    </div>

    <div class="min-h-5 text-sm">
        <x-input-error for="values.am_id" />
        <x-input-error for="values.synced_lyrics" />
        <x-input-error for="synced_lyrics" />
    </div>

    @include('livewire.edit.partials.review-dialog')
</div>
