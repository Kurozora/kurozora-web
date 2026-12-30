@props(['methods', 'method', 'focusOn', 'account' => null])

<div
    data-identity-confirmation
    data-identity-method="{{ $method }}"
    @if ($account !== null) data-identity-account="{{ $account }}" @endif
    wire:ignore.self
    x-data
    x-on:{{ $focusOn }}.window="setTimeout(() => $el.dataset.identityMethod === 'password' && $el.querySelector('[data-identity-password]')?.focus(), 250)"
>
    <div class="hidden in-data-[identity-method=passkey]:block">
        {{ $passkey }}
    </div>

    <div class="hidden in-data-[identity-method=apple]:block">
        {{ $apple }}
    </div>

    <div class="hidden in-data-[identity-method=password]:block">
        {{ $password }}

        <div class="mt-4">
            {{ $slot }}
        </div>
    </div>

    <p class="mt-2 text-sm text-red-600" data-identity-error hidden></p>

    @if (count($methods) > 1)
        <div class="mt-4 text-sm">
            <p class="text-secondary">{{ __('Having problems?') }}</p>

            <div class="flex flex-wrap gap-x-4 gap-y-1 mt-1">
                @if (in_array('passkey', $methods))
                    <button type="button" class="text-tint font-medium underline in-data-[identity-method=passkey]:hidden" data-identity-method-option="passkey">{{ __('Use your passkey') }}</button>
                @endif

                @if (in_array('apple', $methods))
                    <button type="button" class="text-tint font-medium underline in-data-[identity-method=apple]:hidden" data-identity-method-option="apple">{{ __('Sign in with Apple') }}</button>
                @endif

                <button type="button" class="text-tint font-medium underline in-data-[identity-method=password]:hidden" data-identity-method-option="password">{{ __('Use your password') }}</button>
            </div>
        </div>
    @endif
</div>
