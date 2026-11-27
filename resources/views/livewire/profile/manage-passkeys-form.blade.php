<x-action-section>
    <x-slot:title>
        {{ __('Passkeys') }}
    </x-slot:title>

    <x-slot:description>
        {{ __('Sign in and confirm it’s you with Face ID, Touch ID, or your device’s screen lock instead of a password.') }}
    </x-slot:description>

    <x-slot:content>
        <div data-passkey-scope data-passkey-registration data-passkey-name="{{ __('Passkey') }}">
            @if ($this->passkeys->isNotEmpty())
                <div class="space-y-4">
                    @foreach ($this->passkeys as $passkey)
                        <div class="flex items-center justify-between gap-4" wire:key="passkey-{{ $passkey->credential_id }}">
                            <div class="flex flex-col text-sm">
                                <span class="font-semibold text-primary">{{ $passkey->authenticator ?? $passkey->name }}</span>

                                <span class="text-secondary">
                                    {{ __('Added :date', ['date' => $passkey->created_at->diffForHumans()]) }}

                                    @if ($passkey->last_used_at !== null)
                                        · {{ __('Last used :date', ['date' => $passkey->last_used_at->diffForHumans()]) }}
                                    @endif
                                </span>
                            </div>

                            <x-confirms-password wire:then="deletePasskey('{{ $passkey->credential_id }}')">
                                <x-outlined-button wire:loading.attr="disabled">
                                    {{ __('Remove') }}
                                </x-outlined-button>
                            </x-confirms-password>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="max-w-xl text-sm text-primary">
                    {{ __('You haven’t added any passkeys yet.') }}
                </div>
            @endif

            <div class="hidden [[data-passkeys-supported]_&]:block">
                <div class="mt-5">
                    <x-confirms-password wire:then="addPasskey">
                        <x-button type="button" wire:loading.attr="disabled">
                            {{ __('Add Passkey') }}
                        </x-button>
                    </x-confirms-password>
                </div>
            </div>

            <x-auth.passkey-error class="mt-2" />
        </div>
    </x-slot:content>
</x-action-section>
