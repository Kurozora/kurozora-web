<div class="xl:safe-area-inset">
    @if ($this->pendingDelete !== null)
        <div class="flex flex-wrap items-center gap-x-4 gap-y-1 mb-6 ml-4 mr-4 pt-3 pb-3 pl-4 pr-4 bg-secondary text-sm rounded-xl">
            <div class="flex flex-col flex-1 min-w-0 gap-1">
                <p>
                    {{ $this->pendingDelete->takes_effect_at === null
                        ? __(':x asked to delete this anime. It waits for the owner because it’s in more than 25 libraries.', ['x' => $this->pendingDelete->user?->username ?? __('A staff member')])
                        : __(':x asked to delete this anime. It’s deleted :y.', ['x' => $this->pendingDelete->user?->username ?? __('A staff member'), 'y' => $this->pendingDelete->takes_effect_at->isoFormat('lll')]) }}
                </p>

                @if ($this->pendingDelete->titleDuplicates->isNotEmpty())
                    <x-title-duplicates :duplicates="$this->pendingDelete->titleDuplicates" />
                @endif
            </div>

            @if ($isOwner && $this->pendingDelete->takes_effect_at === null)
                <button type="button" class="text-red-500 cursor-pointer hover:underline" wire:click="approveDelete">{{ __('Delete Now') }}</button>
            @endif

            @if ($isOwner || $this->pendingDelete->user_id === auth()->id())
                <button type="button" class="text-tint cursor-pointer hover:underline" wire:click="cancelDelete">{{ $isOwner && $this->pendingDelete->user_id !== auth()->id() ? __('Reject') : __('Withdraw') }}</button>
            @endif

            <x-input-error for="cancel" class="w-full" />
        </div>
    @endif

    <x-dialog-modal model="isDeleting" maxWidth="md">
        <x-slot:title>
            {{ __('Delete :x', ['x' => $anime->title]) }}
        </x-slot:title>

        <x-slot:content>
            <div class="flex flex-col gap-4 pt-4 pb-4 pl-4 pr-4">
                <p class="text-sm">
                    @if ($isOwner)
                        {{ __('The title is hidden everywhere at once. Libraries, ratings and favorites are kept, and come back if the title is restored.') }}
                    @else
                        {{ __('The title is hidden everywhere in 48 hours, or once the owner approves when it’s in more than 25 libraries. Libraries, ratings and favorites are kept, and come back if the title is restored.') }}
                    @endif
                </p>

                <div>
                    <p class="block text-sm font-semibold mb-2">{{ __('Reason') }}</p>

                    <x-segmented-control
                        :label="__('Reason')"
                        :options="[\App\Enums\TitleDeletionReason::Duplicate => __('Duplicate'), \App\Enums\TitleDeletionReason::Other => __('Other')]"
                        :selected="$reason"
                        variant="secondary"
                        wire-model="reason"
                    />

                    <x-input-error for="reason" class="mt-1" />
                </div>

                <div>
                    <label @class(['block text-sm font-semibold mb-2', 'text-secondary' => $reason !== \App\Enums\TitleDeletionReason::Duplicate]) for="delete-duplicate-search">{{ __('Duplicate Of') }}</label>

                    <x-edit.title-picker
                        id="delete-duplicate-search"
                        :matches="$this->matches"
                        :picked="$this->keepers"
                        :limit="\App\Services\ContributionService::DELETE_DUPLICATE_LIMIT"
                        :is-disabled="$reason !== \App\Enums\TitleDeletionReason::Duplicate"
                        :placeholder="__('Search for the anime it duplicates')"
                        :empty-text="$reason === \App\Enums\TitleDeletionReason::Duplicate ? __('Add the titles this anime duplicates.') : __('Only a duplicate names other titles.')"
                        toggle-action="toggleKeeper"
                        remove-action="removeKeeper"
                    />

                    <p class="mt-2 text-xs text-secondary">{{ __('Libraries and ratings stay with a deleted duplicate. To move them to the title that stays, merge instead.') }}</p>

                    <x-input-error for="keepers" class="mt-1" />
                </div>

                <div>
                    <label class="block text-sm font-semibold mb-2" for="delete-note">{{ __('Note') }}</label>

                    <x-textarea id="delete-note" rows="3" maxlength="1000" placeholder="{{ $reason === \App\Enums\TitleDeletionReason::Duplicate ? __('What makes it a duplicate?') : __('Why should it be deleted?') }}" wire:model="note" />

                    <x-input-error for="note" class="mt-1" />
                </div>

                <x-auth.identity-confirmation :methods="$this->identityMethods" :method="$this->identityMethod" focus-on="confirming-delete">
                    <x-slot:passkey>
                        <p class="text-sm">{{ $isOwner ? __('Use your passkey to confirm it’s you.') : __('The owner is told. Use your passkey to confirm it’s you.') }}</p>
                    </x-slot:passkey>

                    <x-slot:apple>
                        <p class="text-sm">{{ $isOwner ? __('Sign in with Apple to confirm it’s you.') : __('The owner is told. Sign in with Apple to confirm it’s you.') }}</p>
                    </x-slot:apple>

                    <x-slot:password>
                        <p class="text-sm">{{ $isOwner ? __('Enter your password to confirm it’s you.') : __('The owner is told. Enter your password to confirm it’s you.') }}</p>
                    </x-slot:password>

                    <x-input type="password" class="mt-1 block w-3/4" placeholder="{{ __('Password') }}"
                             data-identity-password
                             wire:model="password"
                             wire:keydown.enter="delete" />
                </x-auth.identity-confirmation>

                <x-input-error for="password" />
            </div>
        </x-slot:content>

        <x-slot:footer>
            <x-outlined-button wire:click="$set('isDeleting', false)" wire:loading.attr="disabled">
                {{ __('Cancel') }}
            </x-outlined-button>

            <x-danger-button class="ml-2" data-confirms-identity="delete" wire:loading.attr="disabled">
                {{ __('Delete') }}
            </x-danger-button>
        </x-slot:footer>
    </x-dialog-modal>
</div>
