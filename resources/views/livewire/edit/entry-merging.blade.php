<div class="xl:safe-area-inset">
    @if ($this->pendingMerge !== null)
        <div class="flex flex-wrap items-center gap-x-4 gap-y-1 mb-6 ml-4 mr-4 pt-3 pb-3 pl-4 pr-4 bg-secondary text-sm rounded-xl">
            <p class="flex-1 min-w-0">
                {{ $this->pendingMerge->contribution->takes_effect_at === null
                    ? __(':x asked to merge this into :y. It waits for the owner because more than 25 people watched it.', ['x' => $this->pendingMerge->contribution->user?->username ?? __('A staff member'), 'y' => $this->pendingMerge->keeper()?->title ?? __('another entry')])
                    : __(':x asked to merge this into :y. It’s merged :z.', ['x' => $this->pendingMerge->contribution->user?->username ?? __('A staff member'), 'y' => $this->pendingMerge->keeper()?->title ?? __('another entry'), 'z' => $this->pendingMerge->contribution->takes_effect_at->isoFormat('lll')]) }}
            </p>

            @if ($isOwner)
                <button type="button" class="text-tint cursor-pointer hover:underline" wire:click="approveMerge">{{ __('Merge Now') }}</button>
            @endif

            @if ($isOwner || $this->pendingMerge->contribution->user_id === auth()->id())
                <button type="button" class="text-tint cursor-pointer hover:underline" wire:click="cancelMerge">{{ $isOwner && $this->pendingMerge->contribution->user_id !== auth()->id() ? __('Reject') : __('Withdraw') }}</button>
            @endif

            <x-input-error for="cancel" class="w-full" />
        </div>
    @endif

    <x-dialog-modal model="isMerging" maxWidth="md">
        <x-slot:title>
            {{ __('Merge :x', ['x' => $entry->title]) }}
        </x-slot:title>

        <x-slot:content>
            <div class="flex flex-col gap-4 pt-4 pb-4 pl-4 pr-4">
                <p class="text-sm">
                    {{ $isSeason
                        ? __('Episodes the other season lacks move to it, and the rest merge into its episodes with the same number. Watched episodes, ratings, notes and comments move along, and this season is deleted.')
                        : __('Watched episodes, ratings, notes and comments move to the episode that stays, and this episode is deleted.') }}
                    {{ $isOwner ? '' : __('That happens in 48 hours, or once the owner approves when more than 25 people watched it.') }}
                </p>

                <div>
                    <label class="block text-sm font-semibold mb-2" for="entry-keeper-search">{{ $isSeason ? __('Season That Stays') : __('Episode That Stays') }}</label>

                    <x-edit.title-picker
                        id="entry-keeper-search"
                        :matches="$this->matches"
                        :picked="new \Illuminate\Database\Eloquent\Collection(array_filter([$this->keeper]))"
                        :limit="1"
                        :placeholder="$isSeason ? __('Season 2') : __('12')"
                        :empty-text="$isSeason ? __('Search for the season that stays.') : __('Search by number or title for the episode that stays.')"
                        toggle-action="pickKeeper"
                        remove-action="clearKeeper"
                    />

                    <x-input-error for="keeper" class="mt-1" />
                </div>

                <div class="min-h-29 text-sm">
                    @if ($this->plan === null)
                        <p class="text-secondary">{{ __('What moves shows here once the one that stays is picked.') }}</p>
                    @elseif (!empty($this->plan['blockers']))
                        <p class="text-red-500">{{ $this->plan['blockers'][0] }}</p>
                    @else
                        <ul class="flex flex-col gap-1 mt-0 mb-0 ml-0 text-secondary">
                            @if ($isSeason)
                                <li>{{ trans_choice('{0} No episodes move over.|{1} 1 episode moves over.|[2,*] :count episodes move over.', $this->plan['counts']['movedEpisodes']) }}</li>
                                <li>{{ trans_choice('{0} No episodes merge.|{1} 1 episode merges into its match.|[2,*] :count episodes merge into their matches.', $this->plan['counts']['mergedEpisodes']) }}</li>
                            @endif
                            <li>{{ trans_choice('{0} No watched episodes move.|{1} 1 watched episode moves.|[2,*] :count watched episodes move.', $this->plan['counts']['watches']) }}</li>
                            <li>{{ trans_choice('{0} No ratings move.|{1} 1 rating moves.|[2,*] :count ratings move.', $this->plan['counts']['ratings']) }}</li>
                            <li>{{ trans_choice('{0} No notes or comments move.|{1} 1 note or comment moves.|[2,*] :count notes and comments move.', $this->plan['counts']['notes'] + $this->plan['counts']['comments']) }}</li>
                        </ul>
                    @endif
                </div>

                <div>
                    <label class="block text-sm font-semibold mb-2" for="entry-merge-note">{{ __('Note') }}</label>

                    <x-textarea id="entry-merge-note" rows="3" maxlength="1000" placeholder="{{ $isSeason ? __('TVDB split this season in two.') : __('TVDB lists this episode twice.') }}" wire:model="note" />

                    <x-input-error for="note" class="mt-1" />
                </div>

                <x-auth.identity-confirmation :methods="$this->identityMethods" :method="$this->identityMethod" focus-on="confirming-entry-merge">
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
                             wire:keydown.enter="merge" />
                </x-auth.identity-confirmation>

                <x-input-error for="password" />
            </div>
        </x-slot:content>

        <x-slot:footer>
            <x-outlined-button wire:click="$set('isMerging', false)" wire:loading.attr="disabled">
                {{ __('Cancel') }}
            </x-outlined-button>

            <x-button class="ml-2" data-confirms-identity="merge" wire:loading.attr="disabled" :disabled="$this->plan === null || !empty($this->plan['blockers'])">
                {{ __('Merge') }}
            </x-button>
        </x-slot:footer>
    </x-dialog-modal>
</div>
