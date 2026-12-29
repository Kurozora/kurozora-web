@props(['userAppTheme', 'slotName' => null, 'embed' => null, 'embedThemeId' => null])

@php
    $isCurrentTheme = $embed !== null && $userAppTheme->identifier() === $embedThemeId;
@endphp

<div
    class="flex flex-col items-center"
    style="width: 100px"
    x-data="personalThemeButton({{ Js::from(['id' => $userAppTheme->identifier(), 'name' => $userAppTheme->name, 'css' => $userAppTheme->toCSS(), 'slot' => $slotName, 'embed' => $embed, 'isCurrent' => $isCurrentTheme]) }})"
    x-on:theme-changed.window="sync($event.detail)"
>
    <button
        type="button"
        title="{{ __('Use this theme') }}"
        style="border-radius: 11px; outline: 2px solid {{ $isCurrentTheme ? 'var(--tint-color)' : 'transparent' }}; outline-offset: 3px;"
        x-bind:style="{ outlineColor: isCurrent ? 'var(--tint-color)' : 'transparent' }"
        x-bind:aria-pressed="isCurrent"
        x-on:click="use()"
    >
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
