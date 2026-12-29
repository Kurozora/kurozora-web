@php
    [$active, $backUrl, $backLabel] = match (true) {
        $embed === \App\Models\UserSetting::PROFILE_THEME_TARGET => ['theme', route('profile.details', auth()->user()), __('Profile')],
        $embed !== null => ['library', route('profile.settings.library.embed', $embed), __('Embed')],
        $slot !== null => ['display', route('profile.settings.display'), __('Display & Blindness')],
        default => ['theme', null, null],
    };
@endphp

<x-settings-layout
    :active="$active"
    :page-title="$embed === \App\Models\UserSetting::PROFILE_THEME_TARGET ? __('Profile Theme') : __('Theme Store')"
    :back-url="$backUrl"
    :back-label="$backLabel"
>
    <x-slot:headerActions>
        <x-theme-creator.create-button />
    </x-slot:headerActions>

    @include('theme-store.partials.content', ['slot' => $slot, 'embed' => $embed, 'embedThemeId' => $embedThemeId, 'showsHeader' => false])
</x-settings-layout>
