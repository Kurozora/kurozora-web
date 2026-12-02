<div class="fixed inset-x-0 bottom-0 z-50 flex justify-center pl-4 pr-4 pointer-events-none" role="status" aria-live="polite" data-notices>
    <template data-notice="library-added">
        <x-notice icon="checkmark" :title="__('Added to Library')" />
    </template>

    <template data-notice="rated">
        <x-notice icon="star_fill" :title="__('Rated')" />
    </template>
</div>
