<section class="flex flex-col gap-3 mb-6 ml-4 mr-4 pt-3 pb-3 pl-4 pr-4 bg-secondary rounded-xl">
    <h2 class="font-semibold">{{ __('Synced Lyrics') }}</h2>

    @foreach ($this->lyrics as $lyric)
        <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-sm" wire:key="synced-lyric-{{ $lyric->id }}">
            <p class="flex-1 min-w-0">
                {{ collect([
                    strtoupper((string) $lyric->language),
                    match ($lyric->timing) { 'word' => __('Word by word'), 'line' => __('Line by line'), default => __('Not synced') },
                    match ($lyric->source) { 'apple' => 'Apple Music', 'lrclib' => 'LRCLIB', default => __('Submitted') },
                    trans_choice('{1} 1 line|[2,*] :count lines', $lyric->lines_count),
                ])->implode(' · ') }}
            </p>

            <span class="text-secondary">{{ match ($lyric->status) { 'approved' => __('Shown'), 'rejected' => __('Hidden'), default => __('Waiting for review') } }}</span>

            @if ($lyric->status === 'approved')
                <button type="button" class="text-tint cursor-pointer hover:underline" wire:click="hide({{ $lyric->id }})">{{ __('Hide') }}</button>
            @else
                <button type="button" class="text-tint cursor-pointer hover:underline" wire:click="show({{ $lyric->id }})">{{ __('Show') }}</button>
            @endif

            <button type="button" class="text-red-500 cursor-pointer hover:underline" wire:click="delete({{ $lyric->id }})">{{ __('Delete') }}</button>
        </div>
    @endforeach

    <div class="flex flex-wrap items-center gap-3 text-sm">
        <label class="text-secondary" for="synced-lyrics-file">{{ $this->lyrics->isEmpty() ? __('Add from an Apple Music TTML file') : __('Replace from an Apple Music TTML file') }}</label>
        <input id="synced-lyrics-file" type="file" accept=".ttml,.xml" class="text-sm" wire:model="ttmlFile" />
        <button type="button" class="text-tint cursor-pointer hover:underline" wire:click="import" wire:loading.attr="disabled">{{ __('Import') }}</button>
    </div>

    <div class="min-h-5">
        <x-input-error for="ttmlFile" />
    </div>
</section>
