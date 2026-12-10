@props(['title' => __('Confirm Password'), 'content' => __('For your security, please confirm your password to continue.'), 'button' => __('Confirm')])

@php
    $confirmableId = md5($attributes->wire('then'));
    $livewireComponent = \Livewire\Livewire::current();
@endphp

<span
    {{ $attributes->wire('then') }}
    {{ $attributes->only('class') }}
    x-data
    x-ref="span"
    x-on:click="$wire.startConfirmingPassword('{{ $confirmableId }}')"
    x-on:password-confirmed.window="setTimeout(() => $event.detail.id === '{{ $confirmableId }}' && $refs.span.dispatchEvent(new CustomEvent('then', { bubbles: false })), 250);"
>
    {{ $slot }}
</span>

@once('confirms-password-' . $livewireComponent->getId())
    <x-dialog-modal model="confirmingPassword">
        <x-slot:title>
            {{ $title }}
        </x-slot:title>

        <x-slot:content>
            <div class="pt-4 pb-4 pl-4 pr-4">
                <x-auth.identity-confirmation :methods="$livewireComponent->identityMethods" :method="$livewireComponent->identityMethod" focus-on="confirming-password">
                    <x-slot:passkey>
                        {{ __('For your security, please use your passkey to continue.') }}
                    </x-slot:passkey>

                    <x-slot:apple>
                        {{ __('For your security, please sign in with Apple to continue.') }}
                    </x-slot:apple>

                    <x-slot:password>
                        {{ $content }}
                    </x-slot:password>

                    <x-input type="password" class="mt-1 block w-3/4" placeholder="{{ __('Password') }}"
                                 data-identity-password
                                 wire:model="confirmablePassword"
                                 wire:keydown.enter.prevent="confirmPassword" />
                </x-auth.identity-confirmation>

                <x-input-error for="confirmable_password" class="mt-2" />
            </div>
        </x-slot:content>

        <x-slot:footer>
            <x-outlined-button wire:click="stopConfirmingPassword" wire:loading.attr="disabled">
                {{ __('Nevermind') }}
            </x-outlined-button>

            <x-button class="ml-2" data-confirms-identity="confirmPassword" wire:loading.attr="disabled">
                {{ $button }}
            </x-button>
        </x-slot:footer>
    </x-dialog-modal>
@endonce
