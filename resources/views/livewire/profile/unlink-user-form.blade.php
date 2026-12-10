<div class="flex flex-col gap-2">
    <x-settings.section>
        <x-settings.action-row variant="destructive" wire:click="confirmUserDisconnect" wire:loading.attr="disabled">
            {{ __('Disconnect Child Account') }}
        </x-settings.action-row>
    </x-settings.section>

    <div class="flex flex-col gap-2 pl-4 pr-4 text-sm text-secondary">
        @if ($this->identityMethod === 'passkey')
            <p>{{ __('Once your child’s account is disconnected, you can no longer control it. You will be asked to use your passkey to confirm.') }}</p>
        @elseif ($this->identityMethod === 'apple')
            <p>{{ __('Once your child’s account is disconnected, you can no longer control it. You will be asked to sign in with Apple to confirm.') }}</p>
        @else
            <p>{{ __('Once your child’s account is disconnected, you can no longer control it. You will be asked for your password to confirm the deletion.') }}</p>
        @endif

        <p>{{ __('To delete your child’s account instead, sign-in to their account and use the account deletion form in the settings.') }}</p>
    </div>

    <x-dialog-modal model="confirmingUserDisconnect">
        <x-slot:title>
            {{ __('Disconnect Child Account') }}
        </x-slot:title>

        <x-slot:content>
            <div class="pt-4 pb-4 pl-4 pr-4">
                <x-auth.identity-confirmation :methods="$this->identityMethods" :method="$this->identityMethod" focus-on="confirming-disconnect-user">
                    <x-slot:passkey>
                        <p>{{ __('Are you sure you want to disconnect :x’s account? Use your passkey to confirm.', ['x' => $this->user->username]) }}</p>
                    </x-slot:passkey>

                    <x-slot:apple>
                        <p>{{ __('Are you sure you want to disconnect :x’s account? Sign in with Apple to confirm.', ['x' => $this->user->username]) }}</p>
                    </x-slot:apple>

                    <x-slot:password>
                        <p>{{ __('Are you sure you want to disconnect :x’s account? Enter your password to confirm.', ['x' => $this->user->username]) }}</p>
                    </x-slot:password>

                    <x-input type="password" class="mt-1 block w-3/4" placeholder="{{ __('Password') }}"
                             data-identity-password
                             wire:model="password"
                             wire:keydown.enter="disconnectUser" />
                </x-auth.identity-confirmation>

                <x-input-error for="password" class="mt-2" />
            </div>
        </x-slot:content>

        <x-slot:footer>
            <x-outlined-button wire:click="$toggle('confirmingUserDisconnect')" wire:loading.attr="disabled">
                {{ __('Cancel') }}
            </x-outlined-button>

            <x-danger-button class="ml-2" data-confirms-identity="disconnectUser" wire:loading.attr="disabled">
                {{ __('Disconnect Child') }}
            </x-danger-button>
        </x-slot:footer>
    </x-dialog-modal>
</div>
