<div class="xl:safe-area-inset" data-passkey-scope data-passkey-registration data-passkey-name="{{ __('Passkey') }}">
    <div class="flex flex-col gap-6 pl-4 pr-4">
        <div class="flex flex-col gap-2">
            <x-settings.section>
                @forelse ($this->passkeys as $passkey)
                    @unless ($loop->first)
                        <x-settings.separator />
                    @endunless

                    <div class="flex items-center gap-3 pt-2 pb-2 pl-4 pr-4" wire:key="passkey-{{ $passkey->credential_id }}">
                        <div class="flex flex-col flex-1 min-w-0">
                            <p class="leading-tight truncate">{{ $passkey->authenticator ?? $passkey->name }}</p>

                            <p class="text-sm leading-tight text-secondary truncate">
                                {{ __('Added :date', ['date' => $passkey->created_at->diffForHumans()]) }}

                                @if ($passkey->last_used_at !== null)
                                    · {{ __('Last used :date', ['date' => $passkey->last_used_at->diffForHumans()]) }}
                                @endif
                            </p>
                        </div>

                        <x-confirms-password class="shrink-0" wire:then="deletePasskey('{{ $passkey->credential_id }}')">
                            <button class="text-red-500" type="button" wire:loading.attr="disabled">
                                {{ __('Remove') }}
                            </button>
                        </x-confirms-password>
                    </div>
                @empty
                    <p class="flex items-center h-11 pl-4 pr-4 text-secondary">{{ __('You haven’t added any passkeys yet.') }}</p>
                @endforelse
            </x-settings.section>

            <x-auth.passkey-error class="pl-4 pr-4" />
        </div>

        <div class="hidden [[data-passkeys-supported]_&]:block">
            <div class="flex justify-end">
                <x-confirms-password wire:then="addPasskey">
                    <x-button type="button" wire:loading.attr="disabled">
                        {{ __('Add Passkey') }}
                    </x-button>
                </x-confirms-password>
            </div>
        </div>
    </div>
</div>
