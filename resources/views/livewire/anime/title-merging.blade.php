<div class="xl:safe-area-inset">
    @if ($this->pendingMerge !== null)
        <div class="flex flex-wrap items-center gap-x-4 gap-y-1 mb-6 ml-4 mr-4 pt-3 pb-3 pl-4 pr-4 bg-secondary text-sm rounded-xl">
            <p class="flex-1 min-w-0">
                {{ $this->pendingMerge->contribution->takes_effect_at === null
                    ? __(':x asked to merge this anime into :y. It waits for the owner because it’s in more than 25 libraries.', ['x' => $this->pendingMerge->contribution->user?->username ?? __('A staff member'), 'y' => $this->pendingMerge->keeper()?->title ?? __('another title')])
                    : __(':x asked to merge this anime into :y. It’s merged :z.', ['x' => $this->pendingMerge->contribution->user?->username ?? __('A staff member'), 'y' => $this->pendingMerge->keeper()?->title ?? __('another title'), 'z' => $this->pendingMerge->contribution->takes_effect_at->isoFormat('lll')]) }}
            </p>

            @if ($isOwner && $this->pendingMerge->contribution->takes_effect_at === null)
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
            {{ __('Merge :x', ['x' => $anime->title]) }}
        </x-slot:title>

        <x-slot:content>
            <div class="flex flex-col gap-4 pt-4 pb-4 pl-4 pr-4">
                <p class="text-sm">
                    {{ $isOwner
                        ? __('Libraries, ratings, favorites, reminders, notes and watched episodes move to the title that stays, and this anime is deleted. Its address leads to the title that stays.')
                        : __('Libraries, ratings, favorites, reminders, notes and watched episodes move to the title that stays, and this anime is deleted. That happens in 48 hours, or once the owner approves when the anime is in more than 25 libraries.') }}
                </p>

                <div>
                    <label class="block text-sm font-semibold mb-2" for="merge-keeper-search">{{ __('Title That Stays') }}</label>

                    <x-edit.title-picker
                        id="merge-keeper-search"
                        :matches="$this->matches"
                        :picked="new \Illuminate\Database\Eloquent\Collection(array_filter([$this->keeper]))"
                        :limit="1"
                        :placeholder="__('Case Closed')"
                        :empty-text="__('Search for the title that stays.')"
                        toggle-action="pickKeeper"
                        remove-action="clearKeeper"
                    />

                    <x-input-error for="keeper" class="mt-1" />
                </div>

                <div class="min-h-29 text-sm">
                    @if ($this->plan === null)
                        <p class="text-secondary">{{ __('What moves shows here once the title that stays is picked.') }}</p>
                    @elseif (!empty($this->plan['blockers']))
                        <p class="text-red-500">{{ $this->plan['blockers'][0] }}</p>
                    @else
                        <ul class="flex flex-col gap-1 mt-0 mb-0 ml-0 text-secondary">
                            <li>{{ trans_choice('{0} No library entries move.|{1} 1 library entry moves.|[2,*] :count library entries move.', $this->plan['counts']['libraries']) }}</li>
                            <li>{{ trans_choice('{0} No ratings move.|{1} 1 rating moves.|[2,*] :count ratings move.', $this->plan['counts']['ratings']) }}</li>
                            <li>{{ trans_choice('{0} No favorites, reminders or notes move.|{1} 1 favorite, reminder or note moves.|[2,*] :count favorites, reminders and notes move.', $this->plan['counts']['favorites'] + $this->plan['counts']['reminders'] + $this->plan['counts']['notes']) }}</li>
                            <li>{{ trans_choice('{0} No watched episodes move.|{1} 1 watched episode moves.|[2,*] :count watched episodes move.', $this->plan['counts']['watches']) }}</li>

                            @if (!empty($this->plan['externalIDs']))
                                <li>{{ trans_choice('{1} 1 ID the title that stays lacks moves with it.|[2,*] :count IDs the title that stays lacks move with it.', count($this->plan['externalIDs'])) }}</li>
                            @endif
                        </ul>
                    @endif
                </div>

                <div>
                    <label class="block text-sm font-semibold mb-2" for="merge-note">{{ __('Note') }}</label>

                    <x-textarea id="merge-note" rows="3" maxlength="1000" placeholder="{{ __('Same anime as the entry that has a MAL ID.') }}" wire:model="note" />

                    <x-input-error for="note" class="mt-1" />
                </div>

                <x-auth.identity-confirmation :methods="$this->identityMethods" :method="$this->identityMethod" focus-on="confirming-merge">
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
