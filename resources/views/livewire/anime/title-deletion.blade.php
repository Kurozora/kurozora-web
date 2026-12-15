<div class="flex flex-wrap items-center gap-4">
    @if ($this->pendingDelete === null)
        <button type="button" class="text-red-500 cursor-pointer hover:underline" wire:click="startDelete">{{ __('Delete') }}</button>
    @else
        <span class="text-secondary">
            {{ $this->pendingDelete->takes_effect_at === null
                ? __('Deleting once the owner approves')
                : __('Deleting :x', ['x' => $this->pendingDelete->takes_effect_at->setTimezone(config('app.timezone'))->isoFormat('lll')]) }}
        </span>

        @if ($isOwner && $this->pendingDelete->takes_effect_at === null)
            <button type="button" class="text-red-500 cursor-pointer hover:underline" wire:click="approveDelete">{{ __('Approve') }}</button>
        @endif

        @if ($isOwner || $this->pendingDelete->user_id === auth()->id())
            <button type="button" class="text-tint cursor-pointer hover:underline" wire:click="cancelDelete">{{ $isOwner && $this->pendingDelete->user_id !== auth()->id() ? __('Reject') : __('Withdraw') }}</button>
        @endif
    @endif

    <x-input-error for="cancel" />

    <x-dialog-modal model="isDeleting" maxWidth="md">
        <x-slot:title>
            {{ __('Delete :x', ['x' => $anime->title]) }}
        </x-slot:title>

        <x-slot:content>
            <div class="flex flex-col gap-4 pt-4 pb-4 pl-4 pr-4">
                <p class="text-sm">
                    @if ($isOwner)
                        {{ __('The title is hidden everywhere at once. Libraries, ratings and favorites are kept, and come back if the title is restored.') }}
                    @else
                        {{ __('The title is hidden everywhere in 48 hours, or once the owner approves when it’s in more than 25 libraries. Libraries, ratings and favorites are kept, and come back if the title is restored.') }}
                    @endif
                </p>

                <div>
                    <label class="block text-sm font-semibold mb-2" for="delete-note">{{ __('Note') }}</label>

                    <x-textarea id="delete-note" rows="3" maxlength="1000" placeholder="{{ __('Duplicate of another entry.') }}" wire:model="note" />

                    <x-input-error for="note" class="mt-1" />
                </div>

                <x-auth.identity-confirmation :methods="$this->identityMethods" :method="$this->identityMethod" focus-on="confirming-delete">
                    <x-slot:passkey>
                        <p class="text-sm">{{ $isOwner ? __('Use your passkey to confirm it’s you.') : __('The owner is told. Use your passkey to confirm it’s you.') }}</p>
                    </x-slot:passkey>

                    <x-slot:apple>
                        <p class="text-sm">{{ $isOwner ? __('Sign in with Apple to confirm it’s you.') : __('The owner is told. Sign in with Apple to confirm it’s you.') }}</p>
                    </x-slot:apple>

                    <x-slot:password>
                        <p class="text-sm">{{ $isOwner ? __('Enter your password to confirm it’s you.') : __('The owner is told. Enter your password to confirm it’s you.') }}</p>
                    </x-slot:password>

                    <x-input type="password" class="mt-1 block w-3/4" placeholder="{{ __('Password') }}"
                             data-identity-password
                             wire:model="password"
                             wire:keydown.enter="delete" />
                </x-auth.identity-confirmation>

                <x-input-error for="password" />
            </div>
        </x-slot:content>

        <x-slot:footer>
            <x-outlined-button wire:click="$set('isDeleting', false)" wire:loading.attr="disabled">
                {{ __('Cancel') }}
            </x-outlined-button>

            <x-danger-button class="ml-2" data-confirms-identity="delete" wire:loading.attr="disabled">
                {{ __('Delete') }}
            </x-danger-button>
        </x-slot:footer>
    </x-dialog-modal>
</div>
