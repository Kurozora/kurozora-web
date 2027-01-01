<x-settings-layout active="library" :page-title="__('Tracking')" :back-url="route('profile.settings.library')" :back-label="__('Library')" header-image="session" :header-description="__('Choose what happens when the :x extension or :x Connect tracks what you watch.', ['x' => config('app.name')])">
    <div class="xl:safe-area-inset">
        <livewire:profile.tracking-settings-form />
    </div>
</x-settings-layout>
