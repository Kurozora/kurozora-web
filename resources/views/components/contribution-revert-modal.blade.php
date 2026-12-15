<div
    x-data="revertModal({{ Js::from(['modal' => 'change-revert', 'event' => 'change-revert']) }})"
    x-on:change-revert-modal.window="open($event.detail)"
    x-on:change-reverted.window="settle($event.detail)"
    x-on:change-revert-failed.window="fail($event.detail)"
    x-on:user-actions-failed.window="busy = false"
>
    <x-dialog-modal id="change-revert">
        <x-slot:title>
            {{ __('Revert Change') }}
        </x-slot:title>

        <x-slot:content>
            <div class="pt-4 pb-4 pl-4 pr-4 space-y-4">
                <p class="text-sm">{{ __('The field goes back to the value this change replaced, and the revert shows in the history.') }}</p>

                <div>
                    <label class="block text-sm font-semibold mb-2">{{ __('Note') }}</label>

                    <x-textarea
                        x-model="note"
                        rows="3"
                        maxlength="1000"
                        placeholder="{{ __('Why are you reverting this?') }}"
                    />

                    <p class="mt-1 text-sm text-red-600" x-show="error" x-text="error" x-cloak></p>
                </div>
            </div>
        </x-slot:content>

        <x-slot:footer>
            <x-outlined-button x-on:click="close()" x-bind:disabled="busy">
                {{ __('Cancel') }}
            </x-outlined-button>

            <x-button class="ml-2" x-on:click="submit()" x-bind:disabled="busy || note.trim() === ''">
                {{ __('Revert') }}
            </x-button>
        </x-slot:footer>
    </x-dialog-modal>
</div>
