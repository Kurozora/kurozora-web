<x-feed.composer.dialog name="link" :title="__('Add link')">
    <div class="flex flex-col gap-2 pr-4 pb-4 pl-4" x-data="{ linkUrl: '', insert() { const url = this.linkUrl; this.linkUrl = ''; this.closeDialog(); this.$nextTick(() => this.insertLink(url)) } }">
        <x-input
            type="url"
            class="w-full"
            placeholder="{{ __('Paste a link') }}"
            aria-label="{{ __('Paste a link') }}"
            x-model="linkUrl"
            x-on:keydown.enter.prevent="linkUrl !== '' && insert()"
        />

        <x-button type="button" class="w-full" x-bind:disabled="linkUrl === ''" x-on:click="insert()">{{ __('Add link') }}</x-button>
    </div>
</x-feed.composer.dialog>
