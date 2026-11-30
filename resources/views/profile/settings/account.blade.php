<x-settings-layout
    active="account"
    :page-title="$user === auth()->user() ? __(':x Account', ['x' => config('app.name')]) : $user->username"
    :back-url="$user === auth()->user() ? null : route('profile.settings.account')"
    :back-label="$user === auth()->user() ? null : __(':x Account', ['x' => config('app.name')])"
>
    <x-slot:scripts>
        @include('profile.settings.partials.account-scripts')
    </x-slot:scripts>

    @include('profile.settings.partials.account', ['user' => $user])
</x-settings-layout>
