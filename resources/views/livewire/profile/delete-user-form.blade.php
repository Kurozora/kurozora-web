<div>
    <x-settings.action-row variant="destructive" wire:click="confirmUserDeletion" wire:loading.attr="disabled">
        {{ __('Delete Account') }}
    </x-settings.action-row>

    <x-dialog-modal model="confirmingUserDeletion">
        <x-slot:title>
            {{ __('Delete Account') }}
        </x-slot:title>

        <x-slot:content>
            <div class="pt-4 pb-4 pl-4 pr-4">
                <x-auth.identity-confirmation :methods="$this->identityMethods" :method="$this->identityMethod" focus-on="confirming-delete-user">
                    <x-slot:passkey>
                        <p>{{ __('Are you sure you want to delete your account? Once your account is deleted, all of its resources and data will be permanently deleted. Use your passkey to confirm you would like to permanently delete your account.') }}</p>
                    </x-slot:passkey>

                    <x-slot:apple>
                        <p>{{ __('Are you sure you want to delete your account? Once your account is deleted, all of its resources and data will be permanently deleted. Sign in with Apple to confirm you would like to permanently delete your account.') }}</p>
                    </x-slot:apple>

                    <x-slot:password>
                        <p>{{ __('Are you sure you want to delete your account? Once your account is deleted, all of its resources and data will be permanently deleted. Please enter your password to confirm you would like to permanently delete your account.') }}</p>
                    </x-slot:password>

                    <x-input type="password" class="mt-1 block w-3/4" placeholder="{{ __('Password') }}"
                                 data-identity-password
                                 wire:model="password"
                                 wire:keydown.enter="deleteUser" />
                </x-auth.identity-confirmation>

                <x-input-error for="password" class="mt-2" />
            </div>
        </x-slot:content>

        <x-slot:footer>
            <x-outlined-button wire:click="$toggle('confirmingUserDeletion')" wire:loading.attr="disabled">
                {{ __('Nevermind') }}
            </x-outlined-button>

            <x-danger-button class="ml-2" data-confirms-identity="deleteUser" wire:loading.attr="disabled">
                {{ __('Delete Account') }}
            </x-danger-button>
        </x-slot:footer>
    </x-dialog-modal>
</div>
