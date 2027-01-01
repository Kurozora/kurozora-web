<x-settings-layout
    active="account"
    :page-title="__('Discord')"
    header-brand="discord"
    :header-description="__('Show what you’re watching on your Discord profile.')"
    :back-url="route('profile.settings.account')"
    :back-label="__(':x Account', ['x' => config('app.name')])"
>
    <x-slot:scripts>
        @include('profile.settings.partials.account-scripts')
    </x-slot:scripts>

    <div class="xl:safe-area-inset">
        <livewire:profile.discord-settings-form />
    </div>
</x-settings-layout>
