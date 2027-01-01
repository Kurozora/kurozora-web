<div class="flex items-center gap-2 shrink-0">
    <x-feed.composer.character-count />

    <span class="h-6 border-l border-primary" aria-hidden="true"></span>

    <x-circle-button type="button" class="shrink-0" title="{{ __('Add another post') }}" aria-label="{{ __('Add another post') }}" x-bind:disabled="!canAddPost" x-on:mousedown.prevent x-on:click="addPost()">
        @svg('plus', 'fill-current shrink-0', ['width' => '14'])
    </x-circle-button>
</div>
