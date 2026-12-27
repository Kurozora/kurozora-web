<div
    class="absolute flex flex-col bg-primary border border-primary rounded-2xl shadow-xl overflow-hidden z-9"
    style="display: none;"
    x-show="dialog === 'schedule-popover'"
    x-trap="dialog === 'schedule-popover'"
    x-bind:style="position"
    x-on:click.outside="if (dialog === 'schedule-popover' && !$event.target.closest('[data-schedule-trigger]')) closeDialog()"
    x-on:resize.window="if (dialog === 'schedule-popover') place()"
    data-composer-schedule-popover
    role="dialog"
    aria-label="{{ __('Schedule post') }}"
>
    <div class="flex grow" data-composer-schedule-columns>
        <x-feed.composer.schedule-calendar class="grow p-4" />

        <div class="flex flex-col w-44 shrink-0 border-l border-primary">
            <div class="flex flex-col gap-1 pt-2 pr-4 pl-4">
                <p class="flex items-end h-8 text-xs text-secondary" aria-live="polite" x-text="isValid ? timeZoneLabel : {{ Js::from(__('Choose a time in the future.')) }}"></p>

                <x-input type="time" class="w-full" aria-label="{{ __('Time') }}" x-bind:value="timeValue" x-on:change="typeTime($event.target)" />
            </div>

            <div class="relative grow mt-2 pr-2 pl-2 overflow-y-auto no-scrollbar" data-composer-times>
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

    <div class="flex items-center gap-2 shrink-0 h-16 pr-4 pl-4 border-t border-primary">
        <button type="button" class="flex-1 min-w-0 truncate text-left font-semibold text-tint" x-on:click="showDrafts(true)">{{ __('View Scheduled Posts') }}</button>

        <x-button type="button" variant="secondary" x-show="scheduledAt !== null" x-on:click="closeDialog(); scheduledAt = null">{{ __('Clear') }}</x-button>

        <x-button type="button" x-bind:disabled="!isValid" x-on:click="confirm()">
            <span x-show="scheduledAt === null">{{ __('Schedule') }}</span>
            <span x-show="scheduledAt !== null">{{ __('Update') }}</span>
        </x-button>
    </div>
</div>
