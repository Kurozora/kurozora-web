@php
    $groups = [
        __('Playback') => [
            [__('Play the selected lines'), [['S'], ['Space']]],
            [__('Play the current line'), [['R']]],
            [__('Play or pause'), [['B']]],
            [__('Stop'), [['H']]],
            [__('Play the 500 ms before the start'), [['Q']]],
            [__('Play the 500 ms after the end'), [['W']]],
            [__('Play the first 500 ms'), [['E']]],
            [__('Play the last 500 ms'), [['D']]],
            [__('Play from the start to the end of the song'), [['T']]],
        ],
        __('Lines') => [
            [__('Previous line'), [['Z'], ['←'], ['↑']]],
            [__('Next line'), [['X'], ['→'], ['↓'], ['Enter'], ['G']]],
            [__('Select more lines'), [['Shift', '↑'], ['Shift', '↓']]],
            [__('Select all lines'), [['Ctrl', 'A']]],
            [__('Move the line up or down'), [['Alt', '↑'], ['Alt', '↓']]],
            [__('Duplicate the line'), [['Ctrl', 'D']]],
            [__('Delete the selected lines'), [['Ctrl', 'Delete']]],
        ],
        __('Timing') => [
            [__('Start the current line now and go to the next'), [['J']]],
            [__('End the line being sung now'), [['K']]],
            [__('Set the start to now'), [['Alt', '3']]],
            [__('Set the end to now'), [['Alt', '4']]],
            [__('Start 200 ms earlier'), [['C']]],
            [__('End 300 ms later'), [['V']]],
            [__('Start 10 ms earlier or later'), [['Numpad 4'], ['Numpad 6'], ['['], [']']]],
            [__('End 10 ms earlier or later'), [['Numpad 7'], ['Numpad 9'], ['Numpad −'], ['Numpad +'], [','], ['.']]],
            [__('Move by 100 ms instead'), [['Shift', '['], ['Shift', ']'], ['Shift', ','], ['Shift', '.']]],
            [__('Change the end and move the following lines'), [['Shift', 'Numpad −'], ['Shift', 'Numpad +']]],
            [__('Shift Times'), [['Ctrl', 'I']]],
        ],
        __('Word Timing') => [
            [__('In Words mode, hold while each word is sung'), [['J']]],
            [__('Previous word'), [['Alt', '←']]],
            [__('Next word'), [['Alt', '→']]],
            [__('In Words mode, the nudge keys move the selected word'), [['['], [']'], [','], ['.']]],
        ],
        __('Editing') => [
            [__('Undo'), [['Ctrl', 'Z']]],
            [__('Redo'), [['Ctrl', 'Y']]],
            [__('Save the draft now'), [['Ctrl', 'S']]],
            [__('Find and Replace'), [['Ctrl', 'F'], ['Ctrl', 'H']]],
            [__('In the text, go to the next line'), [['Enter']]],
            [__('In the text, add a line after this one'), [['Shift', 'Enter']]],
            [__('Leave the text'), [['Esc']]],
            [__('Preview'), [['F8']]],
            [__('Shortcuts'), [['F1'], ['?']]],
        ],
    ];
@endphp

<x-dialog-modal id="lyrics-editor-shortcuts" maxWidth="md">
    <x-slot:title>
        {{ __('Keyboard Shortcuts') }}
    </x-slot:title>

    <x-slot:description>
        {{ __('They match Aegisub’s, so they work the same as you’re used to.') }}
    </x-slot:description>

    <x-slot:content>
        <div class="flex flex-col gap-6 pt-2 pb-6 pl-4 pr-4">
            @foreach ($groups as $group => $shortcuts)
                <section>
                    <h3 class="mb-2 pl-1 font-semibold">{{ $group }}</h3>

                    <dl class="m-0 bg-secondary rounded-xl">
                        @foreach ($shortcuts as [$action, $combinations])
                            <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-1 min-h-11 ml-4 mr-4 pt-2 pb-2 border-b border-primary text-sm">
                                <dt>{{ $action }}</dt>

                                <dd class="flex flex-wrap items-center gap-2 m-0">
                                    @foreach ($combinations as $keys)
                                        <span class="flex items-center gap-1">
                                            @foreach ($keys as $key)
                                                <kbd class="pl-2 pr-2 bg-tertiary text-xs font-semibold rounded-md" @if ($key === 'Ctrl') data-lyrics-editor-key="control" @elseif ($key === 'Alt') data-lyrics-editor-key="alt" @endif>{{ $key }}</kbd>
                                            @endforeach
                                        </span>
                                    @endforeach
                                </dd>
                            </div>
                        @endforeach
                    </dl>
                </section>
            @endforeach
        </div>
    </x-slot:content>
</x-dialog-modal>
