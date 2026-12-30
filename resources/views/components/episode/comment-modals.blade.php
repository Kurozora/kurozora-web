<x-report-modal subject="comment" :title="__('Report Comment')" :reasons="App\Enums\ReportReason::offeredForPost()" />

<div
    x-data="confirmModal({ modal: 'comment-delete', event: 'comment-delete' })"
    x-on:comment-delete-modal.window="open($event.detail)"
    x-on:comment-deleted.window="settle()"
    x-on:comment-delete-failed.window="busy = false"
>
    <x-dialog-modal id="comment-delete" maxWidth="md">
        <x-slot:title>
            {{ __('Delete Comment') }}
        </x-slot:title>

        <x-slot:content>
            <div class="pt-4 pb-4 pl-4 pr-4">
                <p>{{ __('Delete this comment?') }}</p>
            </div>
        </x-slot:content>

        <x-slot:footer>
            <x-outlined-button x-on:click="close()" x-bind:disabled="busy">
                {{ __('Cancel') }}
            </x-outlined-button>

            <x-button class="ml-2" x-on:click="confirm()" x-bind:disabled="busy">
                {{ __('Delete') }}
            </x-button>
        </x-slot:footer>
    </x-dialog-modal>
</div>
