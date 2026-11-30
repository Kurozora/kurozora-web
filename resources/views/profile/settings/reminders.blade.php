<x-settings-layout active="reminders" :page-title="__('Reminders')" header-image="reminders" :header-description="__('Choose how you\'re reminded about the titles you follow.')">
    <div class="xl:safe-area-inset">
        <div class="pl-4 pr-4">
            <livewire:profile.subscribe-to-reminders />
        </div>
    </div>
</x-settings-layout>
