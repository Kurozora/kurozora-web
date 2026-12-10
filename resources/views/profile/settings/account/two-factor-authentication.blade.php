<x-settings-layout
    active="account"
    :page-title="__('Two-Factor Authentication')"
    header-image="two-factor-authentication"
    :header-description="__('Add additional security to your account using two-factor authentication.')"
    :back-url="route('profile.settings.account')"
    :back-label="__(':x Account', ['x' => config('app.name')])"
>
    <x-slot:scripts>
        @include('profile.settings.partials.account-scripts')
    </x-slot:scripts>

    <livewire:profile.two-factor-authentication-form />
</x-settings-layout>
