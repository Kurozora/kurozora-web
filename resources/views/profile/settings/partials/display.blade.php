@php
    $appearanceSlots = [\App\Enums\ThemeSlot::LIGHT(), \App\Enums\ThemeSlot::DARK()];
    $dynamicSlots = \App\Enums\ThemeSlot::dynamicCases();
@endphp

<div class="xl:safe-area-inset" data-display-settings>
    <div class="flex flex-col gap-6 pl-4 pr-4">
        <x-default-themes />

        <div class="flex flex-col gap-2">
            <x-settings.section :title="__('Appearance')">
                <div class="flex justify-center gap-4 pt-4 pb-4 pl-4 pr-4" style="height: 248px" role="radiogroup" aria-label="{{ __('Appearance') }}" data-appearance-pair>
                    @foreach ($appearanceSlots as $appearanceSlot)
                        <x-settings.appearance-option
                            :slot-name="$appearanceSlot->value"
                            :title="$appearanceSlot->stringValue()"
                            :default-theme="$appearanceSlot->defaultTheme()"
                        />
                    @endforeach
                </div>

                <div class="flex overflow-x-auto overflow-y-hidden pt-4 pb-4" style="height: 248px" data-appearance-lineup hidden>
                    <div class="flex shrink-0 gap-4 mx-auto pl-4 pr-4">
                        @foreach ($dynamicSlots as $dynamicSlot)
                            <x-settings.appearance-option
                                :slot-name="$dynamicSlot->value"
                                :title="$dynamicSlot->stringValue()"
                                :default-theme="$dynamicSlot->defaultTheme()"
                            />
                        @endforeach
                    </div>
                </div>

                <div class="flex items-center h-11 pl-4 pr-4">
                    <x-checkbox :trailing="true" data-appearance-dynamic>{{ __('Dynamic') }}</x-checkbox>
                </div>

                <div data-appearance-automatic-row>
                    <x-settings.separator />

                    <div class="flex items-center h-11 pl-4 pr-4">
                        <x-checkbox :trailing="true" data-appearance-automatic>{{ __('Automatic') }}</x-checkbox>
                    </div>
                </div>

                <div
                    hidden
                    data-appearance-options
                    data-label-system="{{ __('Sync With Device Settings') }}"
                    data-label-day-until-sunset="{{ __('Light Until Sunset') }}"
                    data-label-night-until-sunrise="{{ __('Dark Until Sunrise') }}"
                    data-label-day-until="{{ __('Light Until :x') }}"
                    data-label-night-until="{{ __('Dark Until :x') }}"
                >
                    <x-settings.separator />

                    <a class="flex items-center gap-3 h-11 pl-4 pr-4 transition duration-150 ease-in-out hover:bg-tertiary" href="{{ route('profile.settings.display.schedule') }}" wire:navigate>
                        <span class="flex-1">{{ __('Options') }}</span>

                        <span class="shrink-0 text-secondary" data-appearance-schedule-detail></span>

                        <span class="shrink-0 text-secondary">
                            @svg('chevron_forward', 'fill-current', ['width' => 12])
                        </span>
                    </a>
                </div>
            </x-settings.section>

            <p class="pl-4 pr-4 text-sm text-secondary">{{ __('Dynamic changes your theme through seven stages of the day, from dawn to night, as the sun moves where you are.') }}</p>

            <p class="pl-4 pr-4 text-sm text-secondary" data-appearance-dynamic-location-footer hidden>{{ __('Without location access, sunrise and sunset are estimated from your time zone and may be off by an hour or more.') }}</p>
        </div>

        <div class="flex flex-col gap-2">
            <x-settings.section :title="__('Blindness')">
                <div class="flex items-center h-11 pl-4 pr-4">
                    <x-checkbox :trailing="true" data-appearance-true-black>{{ __('True Black') }}</x-checkbox>
                </div>
            </x-settings.section>

            <p class="pl-4 pr-4 text-sm text-secondary">{{ __('Enable this option if you prefer a darker black color. Or if you value your eyes\' health while using the app in the dark. Or those precious battery juices. Or or or…') }}</p>
        </div>

        <div class="flex flex-col gap-2">
            <x-settings.section>
                <div class="flex items-center h-11 pl-4 pr-4">
                    <x-checkbox :trailing="true" data-large-titles>{{ __('Large Titles') }}</x-checkbox>
                </div>
            </x-settings.section>

            <p class="pl-4 pr-4 text-sm text-secondary">{{ __('Disable this option if you hate the large titles at the top of pages #annoying #too_ugly_for_me') }}</p>
        </div>

        @auth
            <livewire:profile.danmaku-settings-form />
        @endauth

        <div class="flex flex-col gap-2">
            <x-settings.section :title="__('Scroll Edge Effect')" role="radiogroup" :aria-label="__('Scroll Edge Effect')">
                @foreach (['blur' => __('Blur'), 'solid' => __('Solid'), 'alwaysSolid' => __('Always Solid')] as $scrollEdgeEffect => $scrollEdgeEffectTitle)
                    <x-settings.radio-row
                        :title="$scrollEdgeEffectTitle"
                        :value="$scrollEdgeEffect"
                        :checked="$loop->first"
                        :separated="!$loop->first"
                        data-scroll-edge-effect-option
                    />
                @endforeach
            </x-settings.section>

            <p class="pl-4 pr-4 text-sm text-secondary">{{ __('Pick how content fades out behind the bars. Soft and dreamy, a clean hard line, or always there. Your eyes, your call.') }}</p>
        </div>
    </div>
</div>
