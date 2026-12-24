<x-settings-layout
    active="account"
    :page-title="__('Patreon')"
    :header-description="__('Connect your Patreon account so :x can recognize you as one of its patrons.', ['x' => config('app.name')])"
    :back-url="route('profile.settings.account')"
    :back-label="__(':x Account', ['x' => config('app.name')])"
>
    <x-slot:scripts>
        @include('profile.settings.partials.account-scripts')
    </x-slot:scripts>

    <livewire:profile.connect-patreon-form />
</x-settings-layout>
