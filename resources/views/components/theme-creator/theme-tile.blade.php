@props(['userAppTheme', 'slotName' => null])

<div
    class="flex flex-col items-center"
    style="width: 100px"
    x-data="personalThemeButton({ id: 'custom-{{ $userAppTheme->id }}', name: @js($userAppTheme->name), css: @js($userAppTheme->toCSS()), slot: @js($slotName) })"
>
    <button type="button" title="{{ __('Use this theme') }}" x-on:click="use()">
        <x-settings.theme-preview :colors="$userAppTheme->previewColors()" />
    </button>

    <button
        type="button"
        class="max-w-full mt-1.5 text-sm font-semibold leading-5 text-tint truncate hover:underline"
        onclick="window.dispatchEvent(new CustomEvent('theme-creator-open', { detail: {
            id: {{ $userAppTheme->id }},
            name: @js($userAppTheme->name),
            colors: @js($userAppTheme->only(\App\Models\AppTheme::COLOR_FIELDS)),
            statusBarStyle: {{ $userAppTheme->ui_status_bar_style->value }},
            visualEffectView: {{ $userAppTheme->ui_visual_effect_view->value }}
        } }))"
    >{{ $userAppTheme->name }}</button>
</div>
