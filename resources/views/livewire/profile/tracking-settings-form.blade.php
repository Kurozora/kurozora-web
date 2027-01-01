<div class="flex flex-col gap-6 pl-4 pr-4">
    <div class="flex flex-col gap-2">
        <x-settings.section>
            <label class="flex items-center gap-3 h-11 pl-4 pr-4" x-data="{ threshold: {{ (int) $scrobbleThreshold }} }">
                <span class="flex-1 min-w-0 truncate">{{ __('Mark as Watched') }}</span>

                <input
                    class="w-32 cursor-pointer"
                    style="accent-color: var(--tint-color);"
                    type="range"
                    min="80"
                    max="100"
                    wire:model.live.change="scrobbleThreshold"
                    x-on:input="threshold = $event.target.value"
                />

                <span class="w-10 text-right text-tint" x-text="threshold + '%'">{{ $scrobbleThreshold }}%</span>
            </label>
        </x-settings.section>

        <p class="pl-4 pr-4 text-sm text-secondary">{{ __('How much of an episode has to play before it’s marked as watched.') }}</p>
    </div>

    <div class="flex flex-col gap-2">
        <x-settings.section>
            <div class="flex items-center h-11 pl-4 pr-4">
                <x-checkbox :trailing="true" wire:model.live="completesTitles">{{ __('Complete Titles Automatically') }}</x-checkbox>
            </div>
        </x-settings.section>

        <p class="pl-4 pr-4 text-sm text-secondary">{{ __('Move an anime to Completed in your library when its last episode is tracked.') }}</p>
    </div>
</div>
