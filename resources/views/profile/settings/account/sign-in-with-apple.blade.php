<x-settings-layout
    active="account"
    :page-title="__('Sign in with Apple')"
    header-image="sign-in-with-apple"
    :header-description="__('Sign in with Apple is the fast, easy way for you to sign in to :x using the Apple Account you already have.', ['x' => config('app.name')])"
    header-link-url="https://support.apple.com/en-us/102609"
    :back-url="route('profile.settings.account')"
    :back-label="__(':x Account', ['x' => config('app.name')])"
>
    <x-slot:scripts>
        @include('profile.settings.partials.account-scripts')
    </x-slot:scripts>

    <livewire:profile.link-sign-in-with-apple-form />
</x-settings-layout>
