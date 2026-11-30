<x-settings-layout active="privacy" :page-title="__('Blocked Users')" :back-url="route('profile.settings.privacy')" :back-label="__('Privacy')">
    <div class="mb-4 xl:safe-area-inset">
        <p class="pl-4 pr-4 text-sm text-secondary">{{ __('When you block someone, they will be able to see your public messages, but will no longer be able to engage with them. They will also not be able to follow or message you, and you will not see notifications from them.') }}</p>
    </div>

    @include('profile.blocked.partials.content')
</x-settings-layout>
