<x-settings-layout
    active="contributions"
    :page-title="__('Your Contributions')"
    :back-url="$hasMoreContributionPages ? route('profile.settings.contributions') : null"
    :back-label="$hasMoreContributionPages ? __('Contributions') : null"
>
    <livewire:profile.contributions-list />
</x-settings-layout>
