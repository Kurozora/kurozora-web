<div
    x-data="feedMessageModals()"
    x-on:feed-message-modal.window="open($event.detail)"
    x-on:feed-message-edited.window="settle($event.detail)"
    x-on:feed-message-deleted.window="settle($event.detail)"
    x-on:feed-message-reshared.window="settle($event.detail)"
    x-on:feed-message-pinned.window="settle($event.detail)"
    x-on:user-blocked.window="settleBlock($event.detail)"
    x-on:user-actions-failed.window="busy = false"
>
    <x-dialog-modal id="feed-message-edit" maxWidth="md">
        <x-slot:title>
            {{ __('Edit Message') }}
        </x-slot:title>

        <x-slot:content>
            <div class="pt-4 pb-4 pl-4 pr-4">
                <x-textarea class="w-full" rows="4" x-model="content" />
            </div>
        </x-slot:content>

        <x-slot:footer>
            <div class="flex justify-end gap-2">
                <x-outlined-button x-on:click="close()" x-bind:disabled="busy">
                    {{ __('Cancel') }}
                </x-outlined-button>

                <x-button x-on:click="confirmEdit()" x-bind:disabled="busy">
                    {{ __('Save') }}
                </x-button>
            </div>
        </x-slot:footer>
    </x-dialog-modal>

    <x-dialog-modal id="feed-message-pin" maxWidth="md">
        <x-slot:title>
            {{ __('Pin Message') }}
        </x-slot:title>

        <x-slot:content>
            <div class="pt-4 pb-4 pl-4 pr-4">
                <p>{{ __('This will appear at the top of your profile and replace any previously pinned message.') }}</p>
            </div>
        </x-slot:content>

        <x-slot:footer>
            <div class="flex justify-end gap-2">
                <x-outlined-button x-on:click="close()" x-bind:disabled="busy">
                    {{ __('Cancel') }}
                </x-outlined-button>

                <x-button x-on:click="confirmPin()" x-bind:disabled="busy">
                    {{ __('Pin') }}
                </x-button>
            </div>
        </x-slot:footer>
    </x-dialog-modal>

    <x-dialog-modal id="feed-message-unpin" maxWidth="md">
        <x-slot:title>
            {{ __('Unpin Message') }}
        </x-slot:title>

        <x-slot:content>
            <div class="pt-4 pb-4 pl-4 pr-4">
                <p>{{ __('This will no longer appear at the top of your profile.') }}</p>
            </div>
        </x-slot:content>

        <x-slot:footer>
            <div class="flex justify-end gap-2">
                <x-outlined-button x-on:click="close()" x-bind:disabled="busy">
                    {{ __('Cancel') }}
                </x-outlined-button>

                <x-button x-on:click="confirmPin()" x-bind:disabled="busy">
                    {{ __('Unpin') }}
                </x-button>
            </div>
        </x-slot:footer>
    </x-dialog-modal>

    <x-dialog-modal id="feed-message-delete" maxWidth="md">
        <x-slot:title>
            {{ __('Delete Message') }}
        </x-slot:title>

        <x-slot:content>
            <div class="pt-4 pb-4 pl-4 pr-4">
                <p>{{ __('Are you sure you want to delete this message?') }}</p>
            </div>
        </x-slot:content>

        <x-slot:footer>
            <div class="flex justify-end gap-2">
                <x-outlined-button x-on:click="close()" x-bind:disabled="busy">
                    {{ __('Cancel') }}
                </x-outlined-button>

                <x-button x-on:click="confirmDelete()" x-bind:disabled="busy">
                    {{ __('Delete') }}
                </x-button>
            </div>
        </x-slot:footer>
    </x-dialog-modal>

    <x-dialog-modal id="feed-message-quote" maxWidth="md">
        <x-slot:title>
            {{ __('Quote Message') }}
        </x-slot:title>

        <x-slot:content>
            <div class="pt-4 pb-4 pl-4 pr-4">
                <x-textarea class="w-full" rows="4" placeholder="{{ __('Add a comment') }}" x-model="content" />
            </div>
        </x-slot:content>

        <x-slot:footer>
            <div class="flex justify-end gap-2">
                <x-outlined-button x-on:click="close()" x-bind:disabled="busy">
                    {{ __('Cancel') }}
                </x-outlined-button>

                <x-button x-on:click="confirmQuote()" x-bind:disabled="busy">
                    {{ __('Quote') }}
                </x-button>
            </div>
        </x-slot:footer>
    </x-dialog-modal>

    <x-dialog-modal id="feed-message-block" maxWidth="md">
        <x-slot:title>
            <span x-text="(author.blocked ? {{ Js::from(__('Unblock :x')) }} : {{ Js::from(__('Block :x')) }}).replace(':x', () => author.name)"></span>
        </x-slot:title>

        <x-slot:content>
            <div class="pt-4 pb-4 pl-4 pr-4">
                <p x-text="author.blocked ? {{ Js::from(__('They will be able to follow you and view your messages.')) }} : {{ Js::from(__('They will be able to see your public messages, but will no longer be able to engage with them. They will also not be able to follow or message you, and you will not see notifications from them.')) }}"></p>
            </div>
        </x-slot:content>

        <x-slot:footer>
            <div class="flex justify-end gap-2">
                <x-outlined-button x-on:click="close()" x-bind:disabled="busy">
                    {{ __('Cancel') }}
                </x-outlined-button>

                <x-button x-on:click="confirmBlock()" x-bind:disabled="busy">
                    <span x-text="author.blocked ? {{ Js::from(__('Unblock')) }} : {{ Js::from(__('Block')) }}"></span>
                </x-button>
            </div>
        </x-slot:footer>
    </x-dialog-modal>
</div>

@auth
    <x-report-modal subject="feed-message" max-width="md" :title="__('Report Message')" :reasons="App\Enums\ReportReason::offeredForFeedMessage()" />
@endauth
