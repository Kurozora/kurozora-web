@php
    $scheduleOptions = [
        'system' => __('Sync With Device Settings'),
        'sunset' => __('Sunset to Sunrise'),
        'custom' => __('Custom Schedule'),
    ];
@endphp

<x-settings-layout
    active="display"
    :page-title="__('Appearance Schedule')"
    :back-url="route('profile.settings.display')"
    :back-label="__('Display & Blindness')"
>
    <div class="xl:safe-area-inset" data-appearance-schedule>
        <div class="flex flex-col gap-2 pl-4 pr-4">
            <p class="pb-4 pl-4 pr-4 text-sm text-secondary">{{ __('Automatically transition appearance between light and dark based on time preference.') }}</p>

            <x-settings.section role="radiogroup" :aria-label="__('Appearance Schedule')">
                @foreach ($scheduleOptions as $scheduleValue => $scheduleTitle)
                    @unless ($loop->first)
                        <x-settings.separator />
                    @endunless

                    <button
                        class="flex items-center gap-3 w-full h-11 pl-4 pr-4 text-left transition duration-150 ease-in-out hover:bg-tertiary"
                        type="button"
                        role="radio"
                        aria-checked="{{ $scheduleValue === 'system' ? 'true' : 'false' }}"
                        data-appearance-schedule-option="{{ $scheduleValue }}"
                    >
                        <span class="flex-1">{{ $scheduleTitle }}</span>

                        <span @class(['shrink-0 text-tint', 'invisible' => $scheduleValue !== 'system']) data-appearance-schedule-check>
                            @svg('checkmark', 'fill-current', ['width' => 16])
                        </span>
                    </button>
                @endforeach
            </x-settings.section>

            <p class="pl-4 pr-4 text-sm text-secondary" data-appearance-location-footer hidden>{{ __('Without location access, sunrise and sunset are estimated from your time zone and may be off by an hour or more.') }}</p>

            <x-settings.section class="mt-4" data-appearance-custom-schedule hidden>
                <label class="flex items-center justify-between gap-3 pl-4 pr-4 pt-2 pb-2">
                    <span>{{ __('Light Appearance') }}</span>

                    <x-input type="time" value="07:00" data-appearance-light-start />
                </label>

                <x-settings.separator />

                <label class="flex items-center justify-between gap-3 pl-4 pr-4 pt-2 pb-2">
                    <span>{{ __('Dark Appearance') }}</span>

                    <x-input type="time" value="19:00" data-appearance-dark-start />
                </label>
            </x-settings.section>
        </div>
    </div>
</x-settings-layout>
