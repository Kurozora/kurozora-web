@if ($hasBlockedUsers)
    <livewire:components.user-list :user="$user" list="blocked" />
@else
    <x-empty-state :heading="__('No Blocked Accounts')" :description="__('You haven’t blocked anyone yet.')" />
@endif
