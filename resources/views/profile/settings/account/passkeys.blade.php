<x-settings-layout
    active="account"
    :page-title="__('Passkeys')"
    header-image="person.badge.key.fill"
    :header-description="__('Sign in and confirm it’s you with Face ID, Touch ID, or your device’s passcode instead of a password.')"
    :back-url="route('profile.settings.account')"
    :back-label="__(':x Account', ['x' => config('app.name')])"
>
    <x-slot:scripts>
        @include('profile.settings.partials.account-scripts')
    </x-slot:scripts>

    <livewire:profile.manage-passkeys-form />
</x-settings-layout>
