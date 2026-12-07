<x-settings-layout active="library" :page-title="__('Delete Library')" :back-url="route('profile.settings.library')" :back-label="__('Library')">
    <x-slot:scripts>
        @include('profile.settings.partials.account-scripts')
    </x-slot:scripts>

    <livewire:profile.delete-library-form />
</x-settings-layout>
