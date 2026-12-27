<x-settings-layout active="privacy" :page-title="__('Muted Users')" :back-url="route('profile.settings.privacy')" :back-label="__('Privacy')">
    <div class="mb-4 xl:safe-area-inset">
        <p class="pl-4 pr-4 text-sm text-secondary">{{ __('You won’t see messages from people you mute in your feed, or get notifications from them. They won’t know you muted them.') }}</p>
    </div>

    @if ($hasMutedUsers)
        <livewire:components.user-list :user="$user" list="muted" />
    @else
        <x-empty-state :heading="__('No Muted Users')" :description="__('You haven’t muted anyone yet.')" />
    @endif
</x-settings-layout>
