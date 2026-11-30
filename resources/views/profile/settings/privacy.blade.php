<x-settings-layout active="privacy" :page-title="__('Privacy')" header-image="privacy" :header-description="__('Review your privacy settings, manage blocked accounts, and access legal information.')">
    <div class="xl:safe-area-inset">
        <div class="flex flex-col gap-6 pl-4 pr-4">
            @auth
                <x-settings.section>
                    <x-settings.row :href="route('profile.settings.privacy.blocked')" :title="__('Blocked Users')" />
                </x-settings.section>
            @endauth

            <x-settings.section>
                <x-settings.row :href="route('profile.settings.privacy.policy')" :title="__('Privacy')" />
            </x-settings.section>
        </div>
    </div>
</x-settings-layout>
