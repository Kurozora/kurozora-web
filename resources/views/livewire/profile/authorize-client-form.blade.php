<div class="flex flex-col gap-4">
    <x-settings.section>
        <div role="radiogroup" aria-label="{{ __('Account') }}">
            @foreach ($this->accounts as $user)
                @if (!$loop->first)
                    <x-settings.separator />
                @endif

                <button
                    class="flex items-center gap-3 w-full pt-2 pb-2 pl-4 pr-4 text-left transition duration-150 ease-in-out hover:bg-tertiary"
                    type="button"
                    role="radio"
                    aria-checked="{{ $user->slug === $account ? 'true' : 'false' }}"
                    wire:key="account-{{ $user->slug }}"
                    wire:click="$set('account', '{{ $user->slug }}')"
                >
                    <x-user.avatar class="w-12" :user="$user" />

                    <span class="flex-1 min-w-0 truncate">{{ $user->username }}</span>

                    <span @class(['shrink-0 text-tint', 'invisible' => $user->slug !== $account])>
                        @svg('checkmark', 'fill-current', ['width' => 16])
                    </span>
                </button>
            @endforeach
        </div>

        @foreach ($this->signedOutAccounts as $user)
            <x-settings.separator />

            <x-account-switcher.form :action="route('accounts.switch', $user)" wire:key="signed-out-{{ $user->slug }}">
                <button class="flex items-center gap-3 w-full pt-2 pb-2 pl-4 pr-4 text-left transition duration-150 ease-in-out hover:bg-tertiary" type="submit">
                    <x-user.avatar class="w-12" :user="$user" />

                    <span class="flex-1 min-w-0 truncate">{{ $user->username }}</span>

                    <span class="shrink-0 text-tint">{{ __('Sign In') }}</span>
                </button>
            </x-account-switcher.form>
        @endforeach

        <x-settings.separator />

        <x-account-switcher.form :action="route('accounts.create')" method="GET">
            <x-settings.action-row type="submit">{{ __('Add Account') }}</x-settings.action-row>
        </x-account-switcher.form>
    </x-settings.section>

    <x-button class="self-center w-52" type="button" wire:click="confirmConnection" wire:loading.attr="disabled">
        {{ __('Connect') }}
    </x-button>

    <x-dialog-modal model="confirmingConnection">
        <x-slot:title>
            {{ __('Sign In to :x', ['x' => $this->client->name]) }}
        </x-slot:title>

        <x-slot:content>
            <div class="pt-4 pb-4 pl-4 pr-4" wire:key="confirmation-{{ $account }}">
                <x-auth.identity-confirmation :methods="$this->identityMethods" :method="$this->identityMethod" :account="$account" focus-on="confirming-client-authorization">
                    <x-slot:passkey>
                        {{ __('For your security, please use your passkey to continue.') }}
                    </x-slot:passkey>

                    <x-slot:apple>
                        {{ __('For your security, please sign in with Apple to continue.') }}
                    </x-slot:apple>

                    <x-slot:password>
                        {{ __('For your security, please confirm your password to continue.') }}
                    </x-slot:password>

                    <x-input type="password" class="mt-1 block w-3/4" placeholder="{{ __('Password') }}"
                             autocomplete="current-password"
                             data-identity-password
                             wire:model="password"
                             wire:keydown.enter="connect" />
                </x-auth.identity-confirmation>

                <x-input-error for="password" class="mt-2" />
            </div>
        </x-slot:content>

        <x-slot:footer>
            <x-outlined-button wire:click="$toggle('confirmingConnection')" wire:loading.attr="disabled">
                {{ __('Cancel') }}
            </x-outlined-button>

            <x-button class="ml-2" type="button" data-confirms-identity="connect" wire:loading.attr="disabled">
                {{ __('Connect') }}
            </x-button>
        </x-slot:footer>
    </x-dialog-modal>
</div>
