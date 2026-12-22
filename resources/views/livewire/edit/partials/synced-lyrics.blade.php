@php
    $isChanged = in_array('synced_lyrics', $this->changedKeys, true);
    $statusLabels = ['replaced' => __('Replaced'), 'removed' => __('Removed'), 'added' => __('Added')];
    $rowClass = 'flex flex-wrap items-center gap-x-4 gap-y-1 min-h-11 ml-4 mr-4 pt-1.5 pb-1.5 border-t border-primary text-sm';
@endphp

<div>
    <h2 class="mb-3 pl-1 text-lg font-bold">{{ $this->sectionNames['synced_lyrics'] }}</h2>

    <div class="bg-secondary rounded-xl">
        <div class="flex flex-col gap-1.5 ml-4 mr-4 pt-3 pb-3">
            <div class="flex items-center gap-2">
                <label class="text-xs text-secondary" for="edit-synced-lyrics-language">{{ __('TTML File') }}</label>

                @if (in_array('synced_lyrics', $this->waitingKeys, true))
                    <span class="shrink-0 text-xs text-secondary">{{ __('Needs Review') }}</span>
                @endif

                <button type="button" @class(['shrink-0 text-xs text-tint cursor-pointer hover:underline', 'invisible' => !$isChanged]) wire:click="undo('synced_lyrics')">{{ __('Undo') }}</button>
            </div>

            <div class="flex flex-wrap items-center gap-3 text-sm">
                <x-select id="edit-synced-lyrics-language" class="text-sm" width="w-auto" wire:model="lyricsLanguage">
                    <option value="">{{ __('Language from the File') }}</option>

                    @foreach ($this->lyricsLanguages as $code => $name)
                        <option value="{{ $code }}">{{ $name }}</option>
                    @endforeach
                </x-select>

                <label class="text-tint cursor-pointer hover:underline" for="edit-synced-lyrics-file">
                    {{ __('Upload') }}
                    <input id="edit-synced-lyrics-file" type="file" class="hidden" accept=".ttml,.xml" wire:model="newLyricsFile">
                </label>

                <a class="text-tint hover:underline" href="{{ route('songs.edit.lyrics', $this->entry) }}" wire:navigate>{{ __('Open Editor') }}</a>
            </div>

            <p class="text-xs text-secondary">{{ __('A TTML file of up to 1 MB with the lyrics in one language. It replaces the lyrics shown in that language.') }}</p>

            <x-input-error for="values.synced_lyrics" />
        </div>

        @foreach ($this->currentLyrics as $lyric)
            @php
                $replacingLanguage = $this->uploadReplacing($lyric);
                $status = $replacingLanguage !== null ? 'replaced' : (isset($this->lyricsRemovals[$lyric->id]) ? 'removed' : null);
            @endphp

            <div class="{{ $rowClass }}" wire:key="synced-lyrics-{{ $lyric->id }}">
                <p @class(['flex-1 min-w-0', 'text-secondary line-through' => $status !== null])>{{ $this->lyricsSummary($lyric) }}</p>

                <span class="inline-grid text-right text-secondary">
                    @foreach ($statusLabels as $statusKey => $statusLabel)
                        <span @class(['col-start-1 row-start-1', 'invisible' => $status !== $statusKey])>{{ $statusLabel }}</span>
                    @endforeach
                </span>

                <button type="button" class="text-tint cursor-pointer hover:underline" wire:click="previewLyrics('{{ $lyric->id }}')">{{ __('Preview') }}</button>

                <a class="text-tint hover:underline" href="{{ route('songs.edit.lyrics', $this->entry) . '?' . http_build_query(['language' => $lyric->language]) }}" wire:navigate>{{ __('Edit') }}</a>

                <button
                    type="button"
                    class="inline-grid text-tint cursor-pointer hover:underline"
                    wire:click="{{ match ($status) { 'replaced' => 'removeLyricsUpload(' . Js::from($replacingLanguage) . ')', 'removed' => 'keepLyrics(' . $lyric->id . ')', default => 'removeLyrics(' . $lyric->id . ')' } }}"
                >
                    <span @class(['col-start-1 row-start-1', 'invisible' => $status !== null])>{{ __('Remove') }}</span>
                    <span @class(['col-start-1 row-start-1', 'invisible' => $status === null])>{{ __('Undo') }}</span>
                </button>
            </div>
        @endforeach

        @foreach ($this->lyricsUploadDetails as $language => $details)
            <div class="{{ $rowClass }}" wire:key="synced-lyrics-upload-{{ $language }}">
                <p class="flex-1 min-w-0">{{ $details['summary'] }}</p>

                <span class="inline-grid text-right text-secondary">
                    @foreach ($statusLabels as $statusKey => $statusLabel)
                        <span @class(['col-start-1 row-start-1', 'invisible' => $statusKey !== 'added'])>{{ $statusLabel }}</span>
                    @endforeach
                </span>

                <button type="button" class="text-tint cursor-pointer hover:underline" wire:click="previewLyrics({{ Js::from($language) }})">{{ __('Preview') }}</button>

                <button type="button" class="inline-grid text-tint cursor-pointer hover:underline" wire:click="removeLyricsUpload({{ Js::from($language) }})">
                    <span class="col-start-1 row-start-1">{{ __('Remove') }}</span>
                    <span class="col-start-1 row-start-1 invisible">{{ __('Undo') }}</span>
                </button>
            </div>
        @endforeach
    </div>

    <x-dialog-modal model="isPreviewingLyrics" maxWidth="md">
        <x-slot:title>
            {{ __('Preview') }}
        </x-slot:title>

        <x-slot:content>
            <ol class="flex flex-col gap-1 max-h-[60vh] overflow-y-auto pt-4 pb-4 pl-4 pr-4 text-sm">
                @foreach ($this->lyricsPreviewLines as $index => $line)
                    <li class="flex gap-3" wire:key="synced-lyrics-line-{{ $index }}">
                        <span class="w-14 shrink-0 text-secondary tabular-nums">{{ $line['beginMs'] === null ? '' : sprintf('%d:%04.1f', intdiv($line['beginMs'], 60000), ($line['beginMs'] % 60000) / 1000) }}</span>
                        <span class="min-w-0 break-words">{{ $line['text'] }}</span>
                    </li>
                @endforeach
            </ol>
        </x-slot:content>

        <x-slot:footer>
            <x-button x-on:click="show = false">
                {{ __('Done') }}
            </x-button>
        </x-slot:footer>
    </x-dialog-modal>
</div>
