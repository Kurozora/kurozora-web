<x-form-section>
    <x-slot:title>
        {{ __('Update Password') }}
    </x-slot:title>

    <x-slot:description>
        {{ __('Ensure your account is using a long, random password to stay secure.') }}
    </x-slot:description>

    <x-slot:form>
        <div class="col-span-6 sm:col-span-4">
            <x-label for="password" value="{{ __('New Password') }}" />
            <x-input id="password" type="password" class="mt-1 block w-full" wire:model="state.password" autocomplete="new-password" />
            <x-input-error for="password" class="mt-2" />
        </div>

        <div class="col-span-6 sm:col-span-4">
            <x-label for="password_confirmation" value="{{ __('Confirm Password') }}" />
            <x-input id="password_confirmation" type="password" class="mt-1 block w-full" wire:model="state.password_confirmation" autocomplete="new-password" />
            <x-input-error for="password_confirmation" class="mt-2" />
        </div>
    </x-slot:form>

    <x-slot:actions>
        <x-action-message class="mr-3" on="saved">
            {{ __('Saved.') }}
        </x-action-message>

        <x-confirms-password wire:then="updatePassword">
            <x-button wire:loading.attr="disabled">
                {{ __('Save') }}
            </x-button>
        </x-confirms-password>
    </x-slot:actions>
</x-form-section>
