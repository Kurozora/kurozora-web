<x-settings-layout
    :active="$embed ? 'library' : ($slot ? 'display' : 'theme')"
    :page-title="__('Theme Store')"
    :back-url="$embed ? route('profile.settings.library.embed', $embed) : ($slot ? route('profile.settings.display') : null)"
    :back-label="$embed ? __('Embed') : ($slot ? __('Display & Blindness') : null)"
>
    <x-slot:headerActions>
        <x-link-button href="{{ route('theme-store.create') }}" wire:navigate>{{ __('Create') }}</x-link-button>
    </x-slot:headerActions>

    @include('theme-store.partials.content', ['searchAction' => route('profile.settings.theme'), 'slot' => $slot, 'embed' => $embed, 'embedThemeId' => $embedThemeId, 'showsHeader' => false])
</x-settings-layout>
