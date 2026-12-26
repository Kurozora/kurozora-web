<x-report-modal
    subject="parental-guide"
    :title="__('Report Entry')"
    :reasons="App\Enums\ParentalGuideReportReason::getValues()"
    :reason-enum="App\Enums\ParentalGuideReportReason::class"
/>

<div
    x-data="confirmModal({ modal: 'parental-guide-delete', event: 'parental-guide-delete' })"
    x-on:parental-guide-delete-modal.window="open($event.detail)"
    x-on:parental-guide-deleted.window="settle()"
    x-on:user-actions-failed.window="busy = false"
>
    <x-dialog-modal id="parental-guide-delete" maxWidth="md">
        <x-slot:title>
            {{ __('Delete Entry') }}
        </x-slot:title>

        <x-slot:content>
            <div class="pt-4 pb-4 pl-4 pr-4">
                <p>{{ __('Delete this entry?') }}</p>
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
