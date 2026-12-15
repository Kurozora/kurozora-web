<div class="xl:safe-area-inset">
    @if ($isDeleted)
        <div class="flex flex-wrap items-center gap-x-4 gap-y-1 mb-6 ml-4 mr-4 pt-3 pb-3 pl-4 pr-4 bg-secondary text-sm rounded-xl">
            <p class="flex-1 min-w-0">
                {{ $this->appliedMerge !== null
                    ? __('This was merged into :x :y and is hidden everywhere.', ['x' => $this->appliedMerge->keeper()?->title ?? __('another entry'), 'y' => $entry->deleted_at->diffForHumans()])
                    : __('This was deleted :x and is hidden everywhere.', ['x' => $entry->deleted_at->diffForHumans()]) }}
            </p>

            <button type="button" class="text-tint cursor-pointer hover:underline" wire:click="startRestore">{{ $this->appliedMerge !== null ? __('Undo Merge') : __('Restore') }}</button>
        </div>
    @elseif ($this->pendingDelete !== null)
        <div class="flex flex-wrap items-center gap-x-4 gap-y-1 mb-6 ml-4 mr-4 pt-3 pb-3 pl-4 pr-4 bg-secondary text-sm rounded-xl">
            <p class="flex-1 min-w-0">
                {{ $this->pendingDelete->takes_effect_at === null
                    ? __(':x asked to delete this. It waits for the owner.', ['x' => $this->pendingDelete->user?->username ?? __('A staff member')])
                    : __(':x asked to delete this. It’s deleted :y.', ['x' => $this->pendingDelete->user?->username ?? __('A staff member'), 'y' => $this->pendingDelete->takes_effect_at->isoFormat('lll')]) }}
            </p>

            @if ($isOwner)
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
            {{ __('Delete :x', ['x' => $entry->title]) }}
        </x-slot:title>

        <x-slot:content>
            <div class="flex flex-col gap-4 pt-4 pb-4 pl-4 pr-4">
                <p class="text-sm">
                    @if ($entry instanceof \App\Models\Season)
                        {{ $isOwner
                            ? __('The season and its episodes are hidden everywhere at once. Watched episodes and ratings are kept, and come back if it’s restored.')
                            : __('The season and its episodes are hidden everywhere in 48 hours. Watched episodes and ratings are kept, and come back if it’s restored.') }}
                    @else
                        {{ $isOwner
                            ? __('The episode is hidden everywhere at once. Watches and ratings are kept, and come back if it’s restored.')
                            : __('The episode is hidden everywhere in 48 hours. Watches and ratings are kept, and come back if it’s restored.') }}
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
                    <label @class(['block text-sm font-semibold mb-2', 'text-secondary' => $reason !== \App\Enums\TitleDeletionReason::Duplicate]) for="entry-duplicate-search">{{ __('Duplicate Of') }}</label>

                    <x-edit.title-picker
                        id="entry-duplicate-search"
                        :matches="$this->matches"
                        :picked="$this->keepers"
                        :limit="\App\Services\ContributionService::DELETE_DUPLICATE_LIMIT"
                        :is-disabled="$reason !== \App\Enums\TitleDeletionReason::Duplicate"
                        :placeholder="$entry instanceof \App\Models\Season ? __('Season 2') : __('12')"
                        :empty-text="$reason !== \App\Enums\TitleDeletionReason::Duplicate ? __('Only a duplicate names other entries.') : ($entry instanceof \App\Models\Season ? __('Add the seasons this season duplicates.') : __('Add the episodes this episode duplicates.'))"
                        toggle-action="toggleKeeper"
                        remove-action="removeKeeper"
                    />

                    <p class="mt-2 text-xs text-secondary">{{ __('Watched episodes and ratings stay with a deleted duplicate. To move them to the one that stays, merge instead.') }}</p>

                    <x-input-error for="keepers" class="mt-1" />
                </div>

                <div>
                    <label class="block text-sm font-semibold mb-2" for="entry-delete-note">{{ __('Note') }}</label>

                    <x-textarea id="entry-delete-note" rows="3" maxlength="1000" placeholder="{{ $reason === \App\Enums\TitleDeletionReason::Duplicate ? __('TVDB lists this episode twice.') : __('This episode never aired.') }}" wire:model="note" />

                    <x-input-error for="note" class="mt-1" />
                </div>

                <x-auth.identity-confirmation :methods="$this->identityMethods" :method="$this->identityMethod" focus-on="confirming-entry-delete">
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

    <x-dialog-modal model="isRestoring" maxWidth="md">
        <x-slot:title>
            {{ $this->appliedMerge !== null ? __('Undo Merge') : __('Restore :x', ['x' => $entry->title]) }}
        </x-slot:title>

        <x-slot:content>
            <div class="flex flex-col gap-4 pt-4 pb-4 pl-4 pr-4">
                <p class="text-sm">{{ $this->appliedMerge !== null ? __('It shows everywhere again, and the episodes, watched episodes, ratings, notes and comments the merge moved go back to it.') : __('It shows everywhere again with what it had when it was deleted.') }}</p>

                <div>
                    <label class="block text-sm font-semibold mb-2" for="entry-restore-note">{{ __('Note') }}</label>

                    <x-textarea id="entry-restore-note" rows="3" maxlength="1000" placeholder="{{ __('Deleted by mistake.') }}" wire:model="note" />

                    <x-input-error for="note" class="mt-1" />
                </div>

                <x-auth.identity-confirmation :methods="$this->identityMethods" :method="$this->identityMethod" focus-on="confirming-entry-restore">
                    <x-slot:passkey>
                        <p class="text-sm">{{ __('Use your passkey to confirm it’s you.') }}</p>
                    </x-slot:passkey>

                    <x-slot:apple>
                        <p class="text-sm">{{ __('Sign in with Apple to confirm it’s you.') }}</p>
                    </x-slot:apple>

                    <x-slot:password>
                        <p class="text-sm">{{ __('Enter your password to confirm it’s you.') }}</p>
                    </x-slot:password>

                    <x-input type="password" class="mt-1 block w-3/4" placeholder="{{ __('Password') }}"
                             data-identity-password
                             wire:model="password"
                             wire:keydown.enter="restore" />
                </x-auth.identity-confirmation>

                <x-input-error for="password" />
            </div>
        </x-slot:content>

        <x-slot:footer>
            <x-outlined-button wire:click="$set('isRestoring', false)" wire:loading.attr="disabled">
                {{ __('Cancel') }}
            </x-outlined-button>

            <x-button class="ml-2" data-confirms-identity="restore" wire:loading.attr="disabled">
                {{ $this->appliedMerge !== null ? __('Undo Merge') : __('Restore') }}
            </x-button>
        </x-slot:footer>
    </x-dialog-modal>
</div>
