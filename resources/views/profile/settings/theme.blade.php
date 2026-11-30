<x-settings-layout
    :active="$slot ? 'display' : 'theme'"
    :page-title="__('Theme Store')"
    :back-url="$slot ? route('profile.settings.display') : null"
    :back-label="$slot ? __('Display & Blindness') : null"
>
    <x-slot:headerActions>
        <x-link-button href="{{ route('theme-store.create') }}" wire:navigate>{{ __('Create') }}</x-link-button>
    </x-slot:headerActions>

    @include('theme-store.partials.content', ['searchAction' => route('profile.settings.theme'), 'slot' => $slot, 'showsHeader' => false])
</x-settings-layout>
