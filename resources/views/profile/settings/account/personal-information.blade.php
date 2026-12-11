<x-settings-layout
    active="account"
    :page-title="__('Personal Information')"
    header-image="person.text.rectangle.fill"
    :header-description="__('Update your account’s information, such as username and email address.')"
    :back-url="route('profile.settings.account')"
    :back-label="__(':x Account', ['x' => config('app.name')])"
>
    <livewire:profile.update-account-information-form :user="auth()->user()" />
</x-settings-layout>
