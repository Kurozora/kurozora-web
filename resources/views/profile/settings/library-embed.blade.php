<x-settings-layout active="library" :page-title="__('Embed')" :back-url="route('profile.settings.library')" :back-label="__('Library')">
    <div class="xl:safe-area-inset">
        <div class="pl-4 pr-4">
            <livewire:profile.update-library-embed-form :library-embed="$libraryEmbed" />
        </div>
    </div>
</x-settings-layout>
