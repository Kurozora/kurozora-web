@props(['colors', 'statusBarStyle', 'visualEffectView', 'storeUrl', 'updateUrlBase'])

@php
    $groups = [
        __('Background & Surface') => [
            'global_background_color' => __('Background'),
            'table_view_cell_background_color' => __('Row Background'),
            'table_view_cell_selected_background_color' => __('Selected Row Background'),
        ],
        __('Text') => [
            'global_text_color' => __('Text'),
            'global_sub_text_color' => __('Secondary Text'),
            'global_tinted_button_text_color' => __('Tinted Button Text'),
            'table_view_cell_title_text_color' => __('Row Title'),
            'table_view_cell_sub_text_color' => __('Row Subtitle'),
            'table_view_cell_selected_title_text_color' => __('Selected Row Title'),
            'table_view_cell_selected_sub_text_color' => __('Selected Row Subtitle'),
        ],
        __('Tint & Accent') => [
            'global_tint_color' => __('Tint'),
            'global_tinted_background_color' => __('Tinted Background'),
        ],
        __('Navigation Bar') => [
            'global_bar_tint_color' => __('Bar Tint'),
            'global_bar_title_text_color' => __('Bar Title'),
        ],
        __('Borders & Separators') => [
            'global_border_color' => __('Border'),
            'global_separator_color' => __('Separator'),
            'global_separator_color_light' => __('Light Separator'),
        ],
        __('Search Field') => [
            'global_text_field_background_color' => __('Background'),
            'global_text_field_text_color' => __('Text'),
            'global_text_field_placeholder_text_color' => __('Placeholder'),
        ],
        __('Cell Chevron & Action') => [
            'table_view_cell_chevron_color' => __('Row Chevron'),
            'table_view_cell_selected_chevron_color' => __('Selected Row Chevron'),
            'table_view_cell_action_default_color' => __('Action Button'),
        ],
    ];

    $fieldLabels = ['global_blur_background_color' => __('Blur Background')];

    foreach ($groups as $fields) {
        $fieldLabels = [...$fieldLabels, ...$fields];
    }
@endphp

<div
    x-data="themeCreatorToolbar({ colors: @js($colors), statusBarStyle: {{ (int) $statusBarStyle }}, visualEffectView: {{ (int) $visualEffectView }}, fieldLabels: @js($fieldLabels), storeUrl: @js($storeUrl), updateUrlBase: @js($updateUrlBase) })"
    x-cloak
>
    {{-- The toolbar itself, only shown while an editing session is open --}}
    <div class="fixed inset-x-0 bottom-0 z-1000 pointer-events-none" x-show="active" data-theme-creator-toolbar>
        <div class="pointer-events-auto mx-auto flex flex-col max-w-md">
            {{-- Anchored above the bar so it never pushes page content --}}
            <div class="mb-2 ml-4 mr-4 max-h-80 overflow-y-auto rounded-3xl border border-primary bg-blur backdrop-blur-sm shadow-lg" x-show="expanded">
                <template x-if="selectedField === null">
                    <div class="flex flex-col gap-3 p-3">
                        <section class="flex flex-col gap-1">
                            <h3 class="pl-2 pr-2 text-xs font-semibold text-secondary">{{ __('Name') }}</h3>

                            <x-input type="text" class="w-full" placeholder="{{ __('My Theme') }}" x-model="name" />

                            <button type="button" class="self-start pl-2 pr-2 text-xs font-semibold text-red-500" x-show="editingId !== null" x-on:click="remove()">{{ __('Delete Theme') }}</button>
                        </section>

                        @foreach ($groups as $groupTitle => $fields)
                            <section class="flex flex-col gap-1">
                                <h3 class="pl-2 pr-2 text-xs font-semibold text-secondary">{{ $groupTitle }}</h3>

                                <div class="flex flex-col">
                                    @foreach ($fields as $field => $label)
                                        <button type="button" class="flex items-center justify-between gap-3 w-full h-11 pl-2 pr-2" x-on:click="pickColor('{{ $field }}')">
                                            <span class="truncate">{{ $label }}</span>
                                            <span class="shrink-0 w-5 h-5 rounded-full border-2 border-black/20 shadow-md" x-bind:style="'background-color: ' + colors['{{ $field }}']"></span>
                                        </button>

                                        @if (!$loop->last)
                                            <div class="border-t border-black/20"></div>
                                        @endif
                                    @endforeach
                                </div>
                            </section>
                        @endforeach

                        <section class="flex flex-col gap-1">
                            <h3 class="pl-2 pr-2 text-xs font-semibold text-secondary">{{ __('Blur & Status Bar') }}</h3>

                            <div class="flex flex-col">
                                <button type="button" class="flex items-center justify-between gap-3 w-full h-11 pl-2 pr-2" x-on:click="pickColor('global_blur_background_color')">
                                    <span class="truncate">{{ __('Blur Background') }}</span>
                                    <span class="shrink-0 w-5 h-5 rounded-full border-2 border-black/20 shadow-md" x-bind:style="'background-color: ' + colors['global_blur_background_color']"></span>
                                </button>

                                <div class="border-t border-black/20"></div>

                                <div class="flex items-center justify-between gap-3 w-full h-11 pl-2 pr-2">
                                    <span class="truncate">{{ __('Status Bar') }}</span>

                                    <div class="flex items-center gap-3">
                                        <span class="text-xs font-semibold cursor-pointer" x-on:click="setStatusBarStyle({{ \App\Enums\StatusBarStyle::Default }})" x-bind:class="statusBarStyle === {{ \App\Enums\StatusBarStyle::Default }} ? '' : 'text-secondary'">{{ __('Default') }}</span>
                                        <span class="text-xs font-semibold cursor-pointer" x-on:click="setStatusBarStyle({{ \App\Enums\StatusBarStyle::LightContent }})" x-bind:class="statusBarStyle === {{ \App\Enums\StatusBarStyle::LightContent }} ? '' : 'text-secondary'">{{ __('Light Content') }}</span>
                                    </div>
                                </div>

                                <div class="border-t border-black/20"></div>

                                <div class="flex items-center justify-between gap-3 w-full h-11 pl-2 pr-2">
                                    <span class="truncate">{{ __('Blur Style') }}</span>

                                    <div class="flex items-center gap-3">
                                        <span class="text-xs font-semibold cursor-pointer" x-on:click="setVisualEffectView({{ \App\Enums\VisualEffectViewStyle::Light }})" x-bind:class="visualEffectView === {{ \App\Enums\VisualEffectViewStyle::Light }} ? '' : 'text-secondary'">{{ __('Light') }}</span>
                                        <span class="text-xs font-semibold cursor-pointer" x-on:click="setVisualEffectView({{ \App\Enums\VisualEffectViewStyle::Dark }})" x-bind:class="visualEffectView === {{ \App\Enums\VisualEffectViewStyle::Dark }} ? '' : 'text-secondary'">{{ __('Dark') }}</span>
                                    </div>
                                </div>
                            </div>
                        </section>
                    </div>
                </template>

                <template x-if="selectedField !== null">
                    <div class="pl-6 pr-6 pt-4 pb-4">
                        <div class="relative flex items-center justify-center">
                            <button type="button" class="absolute left-0 text-sm font-semibold text-secondary" x-on:click="closePicker()">{{ __('Back') }}</button>
                            <span class="text-sm font-semibold" x-text="fieldLabels[selectedField]"></span>
                        </div>

                        <div class="flex justify-center mt-4">
                            <input
                                type="color"
                                class="w-24 h-24 bg-transparent border border-primary rounded-lg cursor-pointer"
                                style="overflow: hidden;"
                                x-bind:value="nativeColor"
                                x-on:input="setColorFromNative($event.target.value)"
                                data-theme-creator-color-input
                            >
                        </div>

                        <style>
                            [data-theme-creator-color-input]::-webkit-color-swatch-wrapper {
                                padding: 0;
                            }
                            [data-theme-creator-color-input]::-webkit-color-swatch {
                                border: none;
                                border-radius: inherit;
                            }
                            [data-theme-creator-color-input]::-moz-color-swatch {
                                border: none;
                                border-radius: inherit;
                            }
                        </style>

                        <div class="mt-4">
                            <x-input type="text" class="w-full" x-bind:value="colors[selectedField]" x-on:input="setColor(selectedField, $event.target.value)" />
                        </div>
                    </div>
                </template>
            </div>

            {{-- Collapsed bar --}}
            <div class="ml-4 mr-4 mb-4 flex items-center gap-3 pt-2 pr-2 pb-2 pl-4 rounded-3xl border border-primary bg-blur backdrop-blur-sm shadow-lg">
                <button type="button" class="flex-1 text-left text-sm font-semibold truncate" x-on:click="expanded = !expanded">
                    {{ __('Theme Creator') }}
                </button>

                <button type="button" class="text-xs font-semibold text-secondary" x-bind:disabled="saving" x-text="saving ? '{{ __('Saving…') }}' : '{{ __('Save') }}'" x-on:click="save()"></button>

                <x-circle-button type="button" color="glass" title="{{ __('Close') }}" x-on:click="close()">
                    @svg('xmark', 'fill-current', ['width' => 12])
                </x-circle-button>
            </div>
        </div>
    </div>
</div>
