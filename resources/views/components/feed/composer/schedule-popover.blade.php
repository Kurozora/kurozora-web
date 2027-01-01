<x-feed.composer.dialog name="schedule-popover" :title="__('Schedule post')" max-width="lg" :height="null">
    <div class="flex" data-composer-schedule-columns>
        <x-feed.composer.schedule-calendar class="grow pr-4 pl-4" />

        <div class="flex flex-col w-44 shrink-0">
            <div class="flex flex-col gap-1 pr-4">
                <p class="flex items-end h-8 text-xs text-secondary" aria-live="polite" x-text="isValid ? timeZoneLabel : {{ Js::from(__('Choose a time in the future.')) }}"></p>

                <x-input type="time" class="w-full" aria-label="{{ __('Time') }}" x-bind:value="timeValue" x-on:change="typeTime($event.target)" />
            </div>

            <div class="relative grow mt-2 pr-4 overflow-y-auto no-scrollbar" data-composer-times>
                <template x-for="time in times" :key="time.minutes">
                    <button
                        type="button"
                        class="flex items-center justify-center w-full h-10 rounded-full font-semibold tabular-nums"
                        x-bind:class="{ 'bg-tint btn-text-tinted': time.isSelected, 'opacity-50': time.isDisabled }"
                        x-bind:disabled="time.isDisabled"
                        x-bind:aria-pressed="time.isSelected"
                        x-text="time.label"
                        x-on:click="minutes = time.minutes"
                    ></button>
                </template>
            </div>
        </div>
    </div>

    <x-slot:footer>
        <div class="flex items-center gap-2">
            <button type="button" class="flex-1 min-w-0 truncate text-left font-semibold text-tint" x-on:click="showDrafts(dialogAnchor, true)">{{ __('View Scheduled Posts') }}</button>

            <x-button type="button" variant="secondary" x-show="scheduledAt !== null" x-on:click="closeDialog(); scheduledAt = null">{{ __('Clear') }}</x-button>

            <x-button type="button" x-bind:disabled="!isValid" x-on:click="confirm()">
                <span x-show="scheduledAt === null">{{ __('Schedule') }}</span>
                <span x-show="scheduledAt !== null">{{ __('Update') }}</span>
            </x-button>
        </div>
    </x-slot:footer>
</x-feed.composer.dialog>
