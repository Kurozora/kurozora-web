<x-settings-layout active="privacy" :page-title="__('Privacy Policy')" :back-url="route('profile.settings.privacy')" :back-label="__('Privacy')">
    <div class="xl:safe-area-inset">
        <div class="pl-4 pr-4">
            @include('legal.partials.privacy-policy-content')
        </div>
    </div>
</x-settings-layout>
