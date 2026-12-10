<x-settings-layout
    active="account"
    :page-title="__('Rating Style')"
    header-image="rating-style"
    :header-description="__('Choose how much detail you want to give when you rate.')"
    :back-url="$user === auth()->user() ? route('profile.settings.account') : route('profile.settings.user', $user)"
    :back-label="$user === auth()->user() ? __(':x Account', ['x' => config('app.name')]) : $user->username"
>
    <livewire:profile.select-preferred-rating-style-form :user="$user" />
</x-settings-layout>
