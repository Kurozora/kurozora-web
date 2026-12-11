<x-settings-layout
    active="account"
    :page-title="__('Password')"
    header-image="key.circle"
    :header-description="__('Ensure your account is using a long, random password to stay secure.')"
    :back-url="route('profile.settings.account')"
    :back-label="__(':x Account', ['x' => config('app.name')])"
>
    <x-slot:scripts>
        @include('profile.settings.partials.account-scripts')
    </x-slot:scripts>

    <livewire:profile.update-password-form />
</x-settings-layout>
