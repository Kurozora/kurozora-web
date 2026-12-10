<form class="xl:safe-area-inset" wire:submit="updateAccountInformation" data-settings-form>
    <div class="flex flex-col gap-6 pl-4 pr-4">
        <div class="flex flex-col gap-2">
            <x-settings.section :title="__('Username')">
                <x-settings.text-field-row
                    class="{{ $this->canChangeUsername ? '' : 'text-secondary' }}"
                    :label="__('Username')"
                    required
                    autocapitalize="off"
                    autocomplete="username"
                    spellcheck="false"
                    :disabled="!$this->canChangeUsername"
                    wire:model="state.username"
                />
            </x-settings.section>

            <x-input-error class="pl-4 pr-4" for="username" />
        </div>

        <div class="flex flex-col gap-2">
            <x-settings.section :title="__('Email')">
                <x-settings.text-field-row
                    type="email"
                    :label="__('Email')"
                    pattern="[^@\s]+@[^@\s]+\.[^@\s]+"
                    required
                    autocapitalize="off"
                    autocomplete="email"
                    spellcheck="false"
                    wire:model="state.email"
                />

                @unless ($this->hasVerifiedEmail)
                    <x-settings.separator />

                    <x-settings.action-row wire:click="resendVerificationEmail" wire:loading.attr="disabled">
                        {{ __('Resend Email') }}
                    </x-settings.action-row>
                @endunless
            </x-settings.section>

            @if ($errorMessage = $errors->first('email') ?: $errors->first('rate_limit'))
                <p class="pl-4 pr-4 text-sm text-red-600">{{ $errorMessage }}</p>
            @elseif ($this->pendingEmail)
                <p class="pl-4 pr-4 text-sm text-secondary">{{ __('To change your email address to :x, open the links sent to both your current and new email addresses.', ['x' => $this->pendingEmail]) }}</p>
            @elseif (!$this->hasVerifiedEmail)
                <p class="pl-4 pr-4 text-sm text-secondary">{{ __('Account is pending verification. Could you verify your email address by clicking the link we sent you? If you didn’t receive the email, please double-check that the address you entered is correct, and check both your inbox and spam folder. If needed, we’ll gladly send you another.') }}</p>
            @endif

            <x-action-message class="pl-4 pr-4 text-sm text-secondary" on="verification-link-sent">
                {{ __('A new verification link has been sent to the email address you provided during the sign up.') }}
            </x-action-message>
        </div>

        <div class="flex items-center justify-end gap-3">
            <x-action-message class="text-sm text-secondary" on="saved">
                {{ __('Saved.') }}
            </x-action-message>

            <x-button :disabled="blank($state['username']) || blank($state['email'])" data-settings-form-action>
                {{ __('Save') }}
            </x-button>
        </div>
    </div>
</form>
