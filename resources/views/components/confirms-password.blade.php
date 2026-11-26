@props(['title' => __('Confirm Password'), 'content' => __('For your security, please confirm your password to continue.'), 'button' => __('Confirm')])

@php
    $confirmableId = md5($attributes->wire('then'));
    $confirmsWithApple = !empty(auth()->user()?->siwa_id);
@endphp

<span
    {{ $attributes->wire('then') }}
    x-data
    x-ref="span"
    x-on:click="$wire.startConfirmingPassword('{{ $confirmableId }}')"
    x-on:password-confirmed.window="setTimeout(() => $event.detail.id === '{{ $confirmableId }}' && $refs.span.dispatchEvent(new CustomEvent('then', { bubbles: false })), 250);"
>
    {{ $slot }}
</span>

@once
    <x-dialog-modal model="confirmingPassword">
        <x-slot:title>
            {{ $title }}
        </x-slot:title>

        <x-slot:content>
            <div class="pt-4 pb-4 pl-4 pr-4">
                @if ($confirmsWithApple)
                    {{ __('For your security, please sign in with Apple to continue.') }}

                    <x-input-error for="confirmable_password" class="mt-2" />
                @else
                    {{ $content }}

                    <div class="mt-4" x-data="{}" x-on:confirming-password.window="setTimeout(() => $refs.confirmable_password.focus(), 250)">
                        <x-input type="password" class="mt-1 block w-3/4" placeholder="{{ __('Password') }}"
                                     x-ref="confirmable_password"
                                     wire:model="confirmablePassword"
                                     wire:keydown.enter="confirmPassword" />

                        <x-input-error for="confirmable_password" class="mt-2" />
                    </div>
                @endif
            </div>
        </x-slot:content>

        <x-slot:footer>
            <x-outlined-button wire:click="stopConfirmingPassword" wire:loading.attr="disabled">
                {{ __('Nevermind') }}
            </x-outlined-button>

            @if ($confirmsWithApple)
                <x-button class="ml-2" data-confirms-with-apple="confirmPassword" wire:loading.attr="disabled">
                    {{ $button }}
                </x-button>
            @else
                <x-button class="ml-2" wire:click="confirmPassword" wire:loading.attr="disabled">
                    {{ $button }}
                </x-button>
            @endif
        </x-slot:footer>
    </x-dialog-modal>
@endonce
