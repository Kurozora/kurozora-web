<x-settings-layout active="account" :page-title="__('Family')" :back-url="route('profile.settings.account')" :back-label="__(':x Account', ['x' => config('app.name')])">
    <livewire:profile.select-preferred-child-form :user="auth()->user()" />
</x-settings-layout>
