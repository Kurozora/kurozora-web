@php
    $name = fn (?\Illuminate\Database\Eloquent\Model $model) => \App\Support\EntryPresentation::displayName($model);
    $isDuplicate = $reason === \App\Enums\TitleDeletionReason::Duplicate;
@endphp

<div class="xl:safe-area-inset">
    @if ($isDeleted)
        <div class="flex flex-wrap items-center gap-x-4 gap-y-1 mb-6 ml-4 mr-4 pt-3 pb-3 pl-4 pr-4 bg-secondary text-sm rounded-xl">
            <p class="flex-1 min-w-0">
                {{ $this->appliedMerge !== null
                    ? __('This was merged into :x :y and is hidden everywhere.', ['x' => $name($this->appliedMerge->keeper()) ?? __('another entry'), 'y' => $entry->deleted_at->diffForHumans()])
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
            {{ __('Delete :x', ['x' => $name($entry)]) }}
        </x-slot:title>

        <x-slot:content>
            <div class="flex flex-col gap-4 pt-4 pb-4 pl-4 pr-4">
                <p class="text-sm">
                    {{ match ($kind) {
                        'manga', 'game', 'live-action' => $isOwner
                            ? __('The title is hidden everywhere at once. Libraries, ratings and favorites are kept, and come back if the title is restored.')
                            : __('The title is hidden everywhere in 48 hours, or once the owner approves when it’s in more than 25 libraries. Libraries, ratings and favorites are kept, and come back if the title is restored.'),
                        'person' => $isOwner
                            ? __('The person and their credits are hidden everywhere at once. Ratings and notes are kept, and come back if they’re restored.')
                            : __('The person and their credits are hidden everywhere in 48 hours. Ratings and notes are kept, and come back if they’re restored.'),
                        'character' => $isOwner
                            ? __('The character and their appearances are hidden everywhere at once. Ratings and notes are kept, and come back if they’re restored.')
                            : __('The character and their appearances are hidden everywhere in 48 hours. Ratings and notes are kept, and come back if they’re restored.'),
                        'song' => $isOwner
                            ? __('The song is hidden everywhere at once. Ratings and notes are kept, and come back if it’s restored.')
                            : __('The song is hidden everywhere in 48 hours. Ratings and notes are kept, and come back if it’s restored.'),
                        'season' => $isOwner
                            ? __('The season and its episodes are hidden everywhere at once. Watched episodes and ratings are kept, and come back if it’s restored.')
                            : __('The season and its episodes are hidden everywhere in 48 hours. Watched episodes and ratings are kept, and come back if it’s restored.'),
                        'volume' => $isOwner
                            ? __('The volume is hidden everywhere at once. Its chapters stay, as chapters not yet in a volume, and go back into it if it’s restored.')
                            : __('The volume is hidden everywhere in 48 hours. Its chapters stay, as chapters not yet in a volume, and go back into it if it’s restored.'),
                        'chapter' => $isOwner
                            ? __('The chapter is hidden everywhere at once. Reading positions are kept, and it comes back if it’s restored.')
                            : __('The chapter is hidden everywhere in 48 hours. Reading positions are kept, and it comes back if it’s restored.'),
                        default => $isOwner
                            ? __('The episode is hidden everywhere at once. Watches and ratings are kept, and come back if it’s restored.')
                            : __('The episode is hidden everywhere in 48 hours. Watches and ratings are kept, and come back if it’s restored.'),
                    } }}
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
                        :placeholder="match ($kind) { 'manga' => __('Search for the manga it duplicates'), 'game' => __('Search for the game it duplicates'), 'live-action' => __('Search for the live action it duplicates'), 'person' => __('Search for the person it duplicates'), 'character' => __('Search for the character it duplicates'), 'song' => __('Search for the song it duplicates'), 'season' => __('Search for the season it duplicates'), 'volume' => __('Search for the volume it duplicates'), 'chapter' => __('Search for the chapter it duplicates'), default => __('Search for the episode it duplicates') }"
                        :empty-text="!$isDuplicate ? __('Only a duplicate names other entries.') : match ($kind) { 'manga' => __('Add the titles this manga duplicates.'), 'game' => __('Add the titles this game duplicates.'), 'live-action' => __('Add the titles this live action duplicates.'), 'person' => __('Add the people this person duplicates.'), 'character' => __('Add the characters this character duplicates.'), 'song' => __('Add the songs this song duplicates.'), 'season' => __('Add the seasons this season duplicates.'), 'volume' => __('Add the volumes this volume duplicates.'), 'chapter' => __('Add the chapters this chapter duplicates.'), default => __('Add the episodes this episode duplicates.') }"
                        toggle-action="toggleKeeper"
                        remove-action="removeKeeper"
                    />

                    <p class="mt-2 text-xs text-secondary">{{ match ($kind) {
                        'manga', 'game', 'live-action' => __('Libraries and ratings stay with a deleted duplicate. To move them to the title that stays, merge instead.'),
                        'person', 'character' => __('Credits and ratings stay with a deleted duplicate. To move them to the one that stays, merge instead.'),
                        'song' => __('Titles, artists and ratings stay with a deleted duplicate. To move them to the song that stays, merge instead.'),
                        'volume' => __('Chapters of a deleted duplicate stay, as chapters not yet in a volume. To move them to the volume that stays, merge instead.'),
                        'chapter' => __('Nothing else depends on a chapter, so deleting a duplicate is enough.'),
                        default => __('Watched episodes and ratings stay with a deleted duplicate. To move them to the one that stays, merge instead.'),
                    } }}</p>

                    <x-input-error for="keepers" class="mt-1" />
                </div>

                <div>
                    <label class="block text-sm font-semibold mb-2" for="entry-delete-note">{{ __('Note') }}</label>

                    <x-textarea id="entry-delete-note" rows="3" maxlength="1000" placeholder="{{ $isDuplicate ? __('What makes it a duplicate?') : __('Why should it be deleted?') }}" wire:model="note" />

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
            {{ $this->appliedMerge !== null ? __('Undo Merge') : __('Restore :x', ['x' => $name($entry)]) }}
        </x-slot:title>

        <x-slot:content>
            <div class="flex flex-col gap-4 pt-4 pb-4 pl-4 pr-4">
                <p class="text-sm">{{ match (true) {
                    $this->appliedMerge === null => __('It shows everywhere again with what it had when it was deleted.'),
                    in_array($kind, ['manga', 'game', 'live-action'], true) => __('It shows everywhere again, and the libraries, ratings, favorites and notes the merge moved go back to it.'),
                    in_array($kind, ['person', 'character'], true) => __('It shows everywhere again, and the credits, ratings and notes the merge moved go back to it.'),
                    $kind === 'song' => __('It shows everywhere again, and the titles, artists, lyrics, ratings and notes the merge moved go back to it.'),
                    $kind === 'volume' => __('It shows everywhere again, and the chapters the merge moved go back to it.'),
                    $kind === 'chapter' => __('It shows everywhere again. Nothing else moves back, because reading positions count chapter numbers.'),
                    default => __('It shows everywhere again, and the episodes, watched episodes, ratings, notes and comments the merge moved go back to it.'),
                } }}</p>

                <div>
                    <label class="block text-sm font-semibold mb-2" for="entry-restore-note">{{ __('Note') }}</label>

                    <x-textarea id="entry-restore-note" rows="3" maxlength="1000" placeholder="{{ __('Why should it come back?') }}" wire:model="note" />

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
