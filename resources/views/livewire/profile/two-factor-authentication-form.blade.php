<div class="xl:safe-area-inset">
    <div class="flex flex-col gap-6 pl-4 pr-4">
        @if (!$this->enabled)
            <div class="flex flex-col gap-2">
                <x-settings.section>
                    <x-confirms-password class="block" wire:then="enableTwoFactorAuthentication">
                        <x-settings.action-row wire:loading.attr="disabled">
                            {{ __('Turn On Two-Factor Authentication') }}
                        </x-settings.action-row>
                    </x-confirms-password>
                </x-settings.section>

                <p class="pl-4 pr-4 text-sm text-secondary">{{ __('When two-factor authentication is on, you’ll enter a code from your authenticator app each time you sign in.') }}</p>
            </div>
        @else
            @if ($showingQrCode)
                <x-settings.section>
                    <div class="flex justify-center pt-4 pb-4 pl-4 pr-4">
                        {!! $this->user->twoFactorQrCodeSvg() !!}
                    </div>
                </x-settings.section>

                <div class="flex flex-col gap-6" data-settings-form>
                    <div class="flex flex-col gap-2">
                        <x-settings.section>
                            @browser('isMac')
                                <x-settings.action-row :href="'apple-' . $this->user->twoFactorQrCodeUrl()" :navigates="false">
                                    {{ __('Set Up in Passwords') }}
                                </x-settings.action-row>

                                <x-settings.separator />
                            @endbrowser

                            <x-settings.copy-row :value="$this->setupKey" :detail="$this->setupKey">
                                {{ __('Setup Key') }}
                            </x-settings.copy-row>

                            @if ($showingConfirmation)
                                <x-settings.separator />

                                <x-settings.text-field-row
                                    :label="__('Verification Code')"
                                    inputmode="numeric"
                                    pattern="[0-9]{6}"
                                    required
                                    autocomplete="one-time-code"
                                    wire:model="code"
                                    wire:keydown.enter="confirmTwoFactorAuthentication"
                                />
                            @endif
                        </x-settings.section>

                        @error('code')
                            <p class="pl-4 pr-4 text-sm text-red-600">{{ $message }}</p>
                        @enderror

                        <p class="pl-4 pr-4 text-sm text-secondary">
                            @if ($showingConfirmation)
                                {{ __('Add the setup key to your authenticator app, or scan the QR code with another device, then enter the code it shows.') }}
                            @else
                                {{ __('Two factor authentication is now enabled. Scan the following QR code using your phone’s authenticator application or enter the setup key.') }}
                            @endif
                        </p>
                    </div>

                    @if ($showingConfirmation)
                        <div class="flex items-center justify-end gap-3">
                            <x-confirms-password wire:then="disableTwoFactorAuthentication">
                                <x-outlined-button wire:loading.attr="disabled">
                                    {{ __('Cancel') }}
                                </x-outlined-button>
                            </x-confirms-password>

                            <x-confirms-password wire:then="confirmTwoFactorAuthentication">
                                <x-button type="button" :disabled="!preg_match('/^[0-9]{6}$/', $code)" data-settings-form-action>
                                    {{ __('Confirm') }}
                                </x-button>
                            </x-confirms-password>
                        </div>
                    @endif
                </div>
            @endif

            @if ($showingRecoveryCodes)
                <div class="flex flex-col gap-2">
                    <x-settings.section :title="__('Recovery Codes')">
                        @foreach ($this->recoveryCodes as $recoveryCode)
                            @unless ($loop->first)
                                <x-settings.separator />
                            @endunless

                            <x-settings.copy-row class="font-mono" :value="$recoveryCode">
                                {{ $recoveryCode }}
                            </x-settings.copy-row>
                        @endforeach

                        <x-settings.separator />

                        <x-settings.action-row :data-settings-copy="implode(PHP_EOL, $this->recoveryCodes)">
                            {{ __('Copy Recovery Codes') }}
                        </x-settings.action-row>
                    </x-settings.section>

                    <p class="pl-4 pr-4 text-sm text-secondary">{{ __('Store these recovery codes in a secure password manager. They can be used to recover access to your account if your two-factor authentication device is lost.') }}</p>
                </div>
            @endif

            @unless ($showingConfirmation)
                <div class="flex flex-col gap-2">
                    <x-settings.section>
                        @if ($showingRecoveryCodes)
                            <x-confirms-password class="block" wire:then="regenerateRecoveryCodes">
                                <x-settings.action-row wire:loading.attr="disabled">
                                    {{ __('Regenerate Recovery Codes') }}
                                </x-settings.action-row>
                            </x-confirms-password>
                        @else
                            <x-confirms-password class="block" wire:then="showRecoveryCodes">
                                <x-settings.action-row wire:loading.attr="disabled">
                                    {{ __('Show Recovery Codes') }}
                                </x-settings.action-row>
                            </x-confirms-password>
                        @endif
                    </x-settings.section>

                    <p class="pl-4 pr-4 text-sm text-secondary">{{ __('Two-factor authentication is on. Keep your recovery codes somewhere safe in case you lose your authenticator app.') }}</p>
                </div>

                <x-settings.section>
                    <x-confirms-password class="block" wire:then="disableTwoFactorAuthentication">
                        <x-settings.action-row variant="destructive" wire:loading.attr="disabled">
                            {{ __('Turn Off Two-Factor Authentication') }}
                        </x-settings.action-row>
                    </x-confirms-password>
                </x-settings.section>
            @endunless
        @endif
    </div>
</div>
