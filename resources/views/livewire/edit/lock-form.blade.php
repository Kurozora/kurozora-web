<div>
    <form wire:submit="lock" class="flex flex-col gap-4 mt-3">
        <div>
            <x-label for="lock-field" :value="__('Field')" />

            <x-select id="lock-field" class="mt-1" wire:model="field">
                <option value="">{{ __('Choose a field') }}</option>

                @foreach ($this->fieldOptions as $key => $name)
                    <option value="{{ $key }}">{{ $name }}</option>
                @endforeach
            </x-select>

            <x-input-error for="field" class="mt-1" />
        </div>

        <div class="flex flex-col gap-2">
            <x-checkbox wire:model="blocksImporters">{{ __('Keep importers out') }}</x-checkbox>
            <x-checkbox wire:model="blocksContributors">{{ __('Make contributors’ changes wait for review') }}</x-checkbox>
            <x-input-error for="blocks" />
        </div>

        <div>
            <x-label for="lock-reason" :value="__('Reason')" />
            <x-input id="lock-reason" type="text" class="mt-1 block w-full" maxlength="255" wire:model="reason" />
            <x-input-error for="reason" class="mt-1" />
        </div>

        <div class="flex items-center justify-end gap-3">
            <x-input-error for="form" />

            <x-button wire:loading.attr="disabled">{{ __('Lock') }}</x-button>
        </div>
    </form>

    <x-dialog-modal model="confirmingWholeTitleLock">
        <x-slot:title>
            {{ __('Lock Whole Title') }}
        </x-slot:title>

        <x-slot:content>
            <div class="pt-4 pb-4 pl-4 pr-4">
                <x-auth.identity-confirmation :methods="$this->identityMethods" :method="$this->identityMethod" focus-on="confirming-whole-title-lock">
                    <x-slot:passkey>
                        <p>{{ __('Locking the whole title applies to every field, and the owner is told. Use your passkey to confirm it’s you.') }}</p>
                    </x-slot:passkey>

                    <x-slot:apple>
                        <p>{{ __('Locking the whole title applies to every field, and the owner is told. Sign in with Apple to confirm it’s you.') }}</p>
                    </x-slot:apple>

                    <x-slot:password>
                        <p>{{ __('Locking the whole title applies to every field, and the owner is told. Enter your password to confirm it’s you.') }}</p>
                    </x-slot:password>

                    <x-input type="password" class="mt-1 block w-3/4" placeholder="{{ __('Password') }}"
                             data-identity-password
                             wire:model="password"
                             wire:keydown.enter="lockWholeTitle" />
                </x-auth.identity-confirmation>

                <x-input-error for="password" class="mt-2" />
            </div>
        </x-slot:content>

        <x-slot:footer>
            <x-outlined-button wire:click="$toggle('confirmingWholeTitleLock')" wire:loading.attr="disabled">
                {{ __('Cancel') }}
            </x-outlined-button>

            <x-button class="ml-2" type="button" data-confirms-identity="lockWholeTitle" wire:loading.attr="disabled">
                {{ __('Lock') }}
            </x-button>
        </x-slot:footer>
    </x-dialog-modal>
</div>
