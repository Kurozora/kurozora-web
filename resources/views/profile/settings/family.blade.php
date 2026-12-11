<x-settings-layout
    active="account"
    :page-title="__('Family')"
    header-image="person.3.fill"
    :header-description="__('Child accounts can be created by a parent or legal guardian for children 12 and younger.')"
    :back-url="route('profile.settings.account')"
    :back-label="__(':x Account', ['x' => config('app.name')])"
>
    <livewire:profile.select-preferred-child-form :user="auth()->user()" />
</x-settings-layout>
