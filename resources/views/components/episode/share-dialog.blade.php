<div
    x-data="episodeShareDialog"
    x-on:episode-share-dialog.window="open($event.detail)"
>
    <x-dialog-modal id="episode-share-panel" maxWidth="md">
        <x-slot:title>
            {{ __('Share') }}
        </x-slot:title>

        <x-slot:content>
            <div x-html="shareHTML"></div>
        </x-slot:content>

        <x-slot:footer>
            <x-button x-on:click="$dispatch('close')">{{ __('Close') }}</x-button>
        </x-slot:footer>
    </x-dialog-modal>
</div>
