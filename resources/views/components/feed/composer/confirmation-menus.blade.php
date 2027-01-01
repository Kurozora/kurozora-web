<x-feed.composer.menu
    name="remove-post"
    :title="__('Delete post?')"
    :message="__('Deleting this post will cause your content to be lost. Are you sure you want to delete it?')"
>
    <x-menu.item class="text-red-500" role="menuitem" icon="trash" x-on:click="removePost()">{{ __('Delete') }}</x-menu.item>
    <x-menu.item role="menuitem" icon="xmark">{{ __('Cancel') }}</x-menu.item>
</x-feed.composer.menu>

<x-feed.composer.menu
    name="close"
    :title="__('Save Draft?')"
    :message="__('You can post it later from your drafts, here or in the app.')"
>
    <x-menu.item
        class="disabled:opacity-50"
        role="menuitem"
        icon="archivebox"
        x-bind:disabled="isSaving || isOverLimit"
        x-on:click="saveDraft(wasScheduled ? scheduledAt : null).then(isSaved => isSaved && finish())"
    >{{ __('Save Draft') }}</x-menu.item>
    <x-menu.item class="text-red-500" role="menuitem" icon="trash" x-on:click="discard()">{{ __('Discard') }}</x-menu.item>
</x-feed.composer.menu>
