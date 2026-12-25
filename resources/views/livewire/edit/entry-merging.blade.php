@php
    $name = fn (?\Illuminate\Database\Eloquent\Model $model) => \App\Support\EntryPresentation::displayName($model);
    $isTitle = in_array($kind, ['manga', 'game', 'live-action'], true);
    $isProfile = in_array($kind, ['person', 'character'], true);
@endphp

<div class="xl:safe-area-inset">
    @if ($this->pendingMerge !== null)
        <div class="flex flex-wrap items-center gap-x-4 gap-y-1 mb-6 ml-4 mr-4 pt-3 pb-3 pl-4 pr-4 bg-secondary text-sm rounded-xl">
            <p class="flex-1 min-w-0">
                {{ $this->pendingMerge->contribution->takes_effect_at === null
                    ? match (true) {
                        $isTitle => __(':x asked to merge this into :y. It waits for the owner because it’s in more than 25 libraries.', ['x' => $this->pendingMerge->contribution->user?->username ?? __('A staff member'), 'y' => $name($this->pendingMerge->keeper()) ?? __('another title')]),
                        $isProfile || $kind === 'song' => __(':x asked to merge this into :y. It waits for the owner.', ['x' => $this->pendingMerge->contribution->user?->username ?? __('A staff member'), 'y' => $name($this->pendingMerge->keeper()) ?? __('another entry')]),
                        default => __(':x asked to merge this into :y. It waits for the owner because more than 25 people watched it.', ['x' => $this->pendingMerge->contribution->user?->username ?? __('A staff member'), 'y' => $name($this->pendingMerge->keeper()) ?? __('another entry')]),
                    }
                    : __(':x asked to merge this into :y. It’s merged :z.', ['x' => $this->pendingMerge->contribution->user?->username ?? __('A staff member'), 'y' => $name($this->pendingMerge->keeper()) ?? __('another entry'), 'z' => $this->pendingMerge->contribution->takes_effect_at->isoFormat('lll')]) }}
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
            {{ __('Merge :x', ['x' => $name($entry)]) }}
        </x-slot:title>

        <x-slot:content>
            <div class="flex flex-col gap-4 pt-4 pb-4 pl-4 pr-4">
                <p class="text-sm">
                    {{ match ($kind) {
                        'game' => $isOwner
                            ? __('Libraries, ratings, favorites and notes move to the title that stays, and this game is deleted. Its address leads to the title that stays.')
                            : __('Libraries, ratings, favorites and notes move to the title that stays, and this game is deleted. That happens in 48 hours, or once the owner approves when the game is in more than 25 libraries.'),
                        'manga' => $isOwner
                            ? __('Libraries, ratings, favorites and notes move to the title that stays, and this manga is deleted. Its address leads to the title that stays.')
                            : __('Libraries, ratings, favorites and notes move to the title that stays, and this manga is deleted. That happens in 48 hours, or once the owner approves when the manga is in more than 25 libraries.'),
                        'live-action' => $isOwner
                            ? __('Libraries, ratings, favorites and notes move to the title that stays, and this live action is deleted. Its address leads to the title that stays.')
                            : __('Libraries, ratings, favorites and notes move to the title that stays, and this live action is deleted. That happens in 48 hours, or once the owner approves when the live action is in more than 25 libraries.'),
                        'person' => $isOwner
                            ? __('Credits, ratings and notes move to the person that stays, and this person is deleted. Their address leads to the person that stays.')
                            : __('Credits, ratings and notes move to the person that stays, and this person is deleted. That happens in 48 hours.'),
                        'character' => $isOwner
                            ? __('Appearances, ratings and notes move to the character that stays, and this character is deleted. Their address leads to the character that stays.')
                            : __('Appearances, ratings and notes move to the character that stays, and this character is deleted. That happens in 48 hours.'),
                        'song' => $isOwner
                            ? __('Titles, artists, lyrics, ratings and notes move to the song that stays, and this song is deleted. Its address leads to the song that stays.')
                            : __('Titles, artists, lyrics, ratings and notes move to the song that stays, and this song is deleted. That happens in 48 hours.'),
                        'season' => __('Episodes the other season lacks move to it, and the rest merge into its episodes with the same number. Watched episodes, ratings, notes and comments move along, and this season is deleted.') . ($isOwner ? '' : ' ' . __('That happens in 48 hours, or once the owner approves when more than 25 people watched it.')),
                        'volume' => __('Its chapters move to the volume that stays, and this volume is deleted.') . ($isOwner ? '' : ' ' . __('That happens in 48 hours.')),
                        'chapter' => __('This chapter is deleted, and the chapter that stays takes its place.') . ($isOwner ? '' : ' ' . __('That happens in 48 hours.')),
                        default => __('Watched episodes, ratings, notes and comments move to the episode that stays, and this episode is deleted.') . ($isOwner ? '' : ' ' . __('That happens in 48 hours, or once the owner approves when more than 25 people watched it.')),
                    } }}
                </p>

                <div>
                    <label class="block text-sm font-semibold mb-2" for="entry-keeper-search">{{ match ($kind) { 'manga', 'game', 'live-action' => __('Title That Stays'), 'person' => __('Person That Stays'), 'character' => __('Character That Stays'), 'song' => __('Song That Stays'), 'season' => __('Season That Stays'), 'volume' => __('Volume That Stays'), 'chapter' => __('Chapter That Stays'), default => __('Episode That Stays') } }}</label>

                    <x-edit.title-picker
                        id="entry-keeper-search"
                        :matches="$this->matches"
                        :picked="new \Illuminate\Database\Eloquent\Collection(array_filter([$this->keeper]))"
                        :limit="1"
                        :placeholder="match ($kind) { 'game' => __('Search for the game to keep'), 'manga' => __('Search for the manga to keep'), 'live-action' => __('Search for the live action to keep'), 'person' => __('Search for the person to keep'), 'character' => __('Search for the character to keep'), 'song' => __('Search for the song to keep'), 'season' => __('Search for the season to keep'), 'volume' => __('Search for the volume to keep'), 'chapter' => __('Search for the chapter to keep'), default => __('Search for the episode to keep') }"
                        :empty-text="match ($kind) { 'manga', 'game', 'live-action' => __('Search for the title that stays.'), 'person' => __('Search for the person that stays.'), 'character' => __('Search for the character that stays.'), 'song' => __('Search by title or artist for the song that stays.'), 'season' => __('Search for the season that stays.'), 'volume' => __('Search by number or title for the volume that stays.'), 'chapter' => __('Search by number or title for the chapter that stays.'), default => __('Search by number or title for the episode that stays.') }"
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
                            @foreach (\App\Services\TitleMergeService::planLines($this->plan, $kind) as $planLine)
                                <li>{{ $planLine }}</li>
                            @endforeach
                        </ul>
                    @endif
                </div>

                <div>
                    <label class="block text-sm font-semibold mb-2" for="entry-merge-note">{{ __('Note') }}</label>

                    <x-textarea id="entry-merge-note" rows="3" maxlength="1000" placeholder="{{ __('Why are they the same?') }}" wire:model="note" />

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
