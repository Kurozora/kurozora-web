<div class="fixed inset-x-0 bottom-0 z-50 flex justify-center pointer-events-none xl:safe-area-inset" role="status" aria-live="polite" data-notices>
    <template data-notice="library-added">
        <x-notice icon="checkmark" :title="__('Added to Library')" />
    </template>

    <template data-notice="rated">
        <x-notice icon="star_fill" :title="__('Rated')" />
    </template>

    <template data-notice="muted">
        <x-notice icon="speaker_slash_fill" :title="__('Muted')" />
    </template>

    <template data-notice="unmuted">
        <x-notice icon="speaker_wave_2_fill" :title="__('Unmuted')" />
    </template>

    <template data-notice="posted">
        <x-notice icon="checkmark" :title="__('Posted')" />
    </template>

    <template data-notice="scheduled">
        <x-notice icon="calendar" :title="__('Scheduled')" />
    </template>

    <template data-notice="turned-off">
        <x-notice icon="checkmark" :title="__('Turned Off')" />
    </template>
</div>

@auth
    <div
        class="fixed z-1000 pointer-events-none"
        style="top: calc(env(safe-area-inset-top, 0px) + 1rem); right: 1rem; width: min(24rem, calc(100vw - 2rem));"
        role="status"
        aria-live="polite"
        data-notification-banners
    ></div>
@endauth
