<x-settings-layout active="music" :page-title="__('Music')" header-image="music" :header-description="__('Connect Apple Music to listen to full songs instead of previews.')">
    <div class="xl:safe-area-inset">
        <div class="pl-4 pr-4">
            <livewire:profile.apple-music-connection />
        </div>
    </div>
</x-settings-layout>
