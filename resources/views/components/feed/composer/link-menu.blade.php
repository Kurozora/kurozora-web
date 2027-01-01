<x-feed.composer.menu name="link" :title="__('Add link')">
    <div class="flex items-center gap-2 p-1" style="width: 18rem;">
        <x-input
            type="url"
            class="flex-1 min-w-0"
            placeholder="{{ __('Paste a link') }}"
            aria-label="{{ __('Paste a link') }}"
            x-model="linkURL"
            x-on:keydown.enter.prevent.stop="submitLink()"
        />

        <x-circle-button type="button" class="shrink-0" title="{{ __('Add link') }}" aria-label="{{ __('Add link') }}" x-bind:disabled="linkURL === ''" x-on:click="submitLink()">
            @svg('checkmark', 'fill-current', ['width' => '14', 'aria-hidden' => 'true'])
        </x-circle-button>
    </div>
</x-feed.composer.menu>
