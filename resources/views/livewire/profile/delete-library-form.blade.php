<div>
    <x-settings.header image="delete-library" :title="__('Delete Library')" :description="__('Permanently delete your library.')" />

    <div class="xl:safe-area-inset">
        <div class="flex flex-col gap-6 pl-4 pr-4">
            <div class="flex flex-col gap-2">
                <x-settings.section>
                    <x-settings.select-row :title="__('Library')" :value="$this->library ? __($this->library->description) : __('Select')" wire:model.live="state.library">
                        <option value="-1" hidden>{{ __('Select library') }}</option>

                        @foreach (App\Enums\UserLibraryKind::asSelectArray() as $value => $libraryKind)
                            <option value="{{ $value }}">{{ __($libraryKind) }}</option>
                        @endforeach
                    </x-settings.select-row>
                </x-settings.section>

                @if ($errorMessage = $errors->first('library'))
                    <p class="pl-4 pr-4 text-sm text-red-600">{{ $errorMessage }}</p>
                @else
                    <p class="pl-4 pr-4 text-sm text-secondary">
                        @if ($this->identityMethod === 'passkey')
                            {{ __('Once your library is deleted, all of its resources and data will be permanently deleted. This includes ratings, favorites, reminders, and watched episodes. You will be asked to use your passkey to confirm the deletion.') }}
                        @elseif ($this->identityMethod === 'apple')
                            {{ __('Once your library is deleted, all of its resources and data will be permanently deleted. This includes ratings, favorites, reminders, and watched episodes. You will be asked to sign in with Apple to confirm the deletion.') }}
                        @else
                            {{ __('Once your library is deleted, all of its resources and data will be permanently deleted. This includes ratings, favorites, reminders, and watched episodes. You will be asked for your password to confirm the deletion.') }}
                        @endif
                    </p>
                @endif
            </div>

            <div class="flex items-center justify-end gap-3">
                <x-action-message on="deleted">
                    @if ($this->library)
                        {{ __(':x library deleted.', ['x' => $this->library->key]) }}
                    @else
                        {{ __('Library deleted.') }}
                    @endif
                </x-action-message>

                <x-danger-button wire:click="confirmLibraryDeletion" wire:loading.attr="disabled">
                    {{ __('Delete Library') }}
                </x-danger-button>
            </div>
        </div>
    </div>

    <!-- Delete Library Confirmation Modal -->
    <x-dialog-modal model="confirmingLibraryDeletion">
        <x-slot:title>
            {{ __('Delete Library') }}
        </x-slot:title>

        <x-slot:content>
            <div class="pt-4 pb-4 pl-4 pr-4">
                <x-auth.identity-confirmation :methods="$this->identityMethods" :method="$this->identityMethod" focus-on="confirming-delete-library">
                    <x-slot:passkey>
                        <p>{{ __('Are you sure you want to delete your library? Once your library is deleted, all of its resources and data will be permanently deleted. Use your passkey to confirm you would like to permanently delete your library.') }}</p>
                    </x-slot:passkey>

                    <x-slot:apple>
                        <p>{{ __('Are you sure you want to delete your library? Once your library is deleted, all of its resources and data will be permanently deleted. Sign in with Apple to confirm you would like to permanently delete your library.') }}</p>
                    </x-slot:apple>

                    <x-slot:password>
                        <p>{{ __('Are you sure you want to delete your library? Once your library is deleted, all of its resources and data will be permanently deleted. Please enter your password to confirm you would like to permanently delete your library.') }}</p>
                    </x-slot:password>

                    <x-input type="password" class="mt-1 block w-3/4" placeholder="{{ __('Password') }}"
                             data-identity-password
                             wire:model="password"
                             wire:keydown.enter="deleteLibrary" />
                </x-auth.identity-confirmation>

                <x-input-error for="password" class="mt-2" />
            </div>
        </x-slot:content>

        <x-slot:footer>
            <x-outlined-button wire:click="$toggle('confirmingLibraryDeletion')" wire:loading.attr="disabled">
                {{ __('Nevermind') }}
            </x-outlined-button>

            <x-danger-button class="ml-2" data-confirms-identity="deleteLibrary" wire:loading.attr="disabled">
                {{ __('Delete Library') }}
            </x-danger-button>
        </x-slot:footer>
    </x-dialog-modal>
</div>
