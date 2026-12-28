<x-notification-banner
    :id="$notification->id"
    :title="$notification->localized_type"
    :description="$notification->description"
    :href="$notification->destinationUrl"
>
    <x-slot:icon>
        <x-settings.icon class="shrink-0" :image="$notification->iconAsset" />
    </x-slot:icon>
</x-notification-banner>
