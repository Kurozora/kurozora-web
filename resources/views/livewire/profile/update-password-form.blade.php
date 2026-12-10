<div class="xl:safe-area-inset" data-settings-form>
    <div class="flex flex-col gap-6 pl-4 pr-4">
        <div class="flex flex-col gap-2">
            <x-settings.section>
                <x-settings.text-field-row
                    type="password"
                    :label="__('New Password')"
                    required
                    autocomplete="new-password"
                    wire:model="state.password"
                    data-settings-form-name="password"
                />

                <x-settings.separator />

                <x-settings.text-field-row
                    type="password"
                    :label="__('Confirm New Password')"
                    required
                    autocomplete="new-password"
                    wire:model="state.password_confirmation"
                    data-settings-form-matches="password"
                />
            </x-settings.section>

            @if ($errorMessage = $errors->first('password') ?: $errors->first('password_confirmation'))
                <p class="pl-4 pr-4 text-sm text-red-600">{{ $errorMessage }}</p>
            @endif
        </div>

        <div class="flex items-center justify-end gap-3">
            <x-action-message class="text-sm text-secondary" on="saved">
                {{ __('Saved.') }}
            </x-action-message>

            <x-confirms-password wire:then="updatePassword">
                <x-button type="button" :disabled="blank($state['password']) || $state['password'] !== $state['password_confirmation']" data-settings-form-action>
                    {{ __('Change') }}
                </x-button>
            </x-confirms-password>
        </div>
    </div>
</div>
