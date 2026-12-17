<div>
    @if ($this->waitingDeletes->isEmpty() && $this->deletedTitles->isEmpty() && empty($this->deletedEntries['waiting']) && empty($this->deletedEntries['deleted']))
        <x-empty-state :heading="__('No Deleted Titles')" :description="__('Titles waiting to be deleted and deleted titles show up here.')" />
    @endif

    @if ($this->waitingDeletes->isNotEmpty())
        <section class="mb-6 xl:safe-area-inset">
            <h2 class="pl-4 pr-4 text-lg font-bold">{{ __('Waiting to Be Deleted') }}</h2>

            <div class="pl-4 pr-4">
                @foreach ($this->waitingDeletes as $contribution)
                    <article class="flex items-center gap-3 pt-3 pb-3 border-b border-primary" wire:key="waiting-{{ $contribution->id }}">
                        <x-edit.thumbnail :url="\App\Support\EntryPresentation::firstImage($contribution->model, \App\Enums\MediaCollection::Poster, 'anime_poster')" class="w-10 h-14" :is-blurred="\App\Support\EntryPresentation::isAboveViewerTvRating($contribution->model)" />

                        <div class="flex flex-col flex-1 min-w-0 gap-1">
                            <div class="flex flex-wrap items-baseline gap-x-2">
                                @if ($contribution->model !== null)
                                    <x-simple-link class="text-sm font-semibold" href="{{ route('anime.edit', $contribution->model) }}" wire:navigate>{{ $contribution->model->title }}</x-simple-link>
                                @else
                                    <p class="text-sm font-semibold">{{ __('Unknown Title') }}</p>
                                @endif

                                @if (\App\Support\EntryPresentation::isAboveViewerTvRating($contribution->model))
                                    <x-staff.nsfw-badge />
                                @endif

                                <span class="text-sm text-secondary">
                                    @if ($contribution->kind->is(\App\Enums\ContributionKind::Merge))
                                        {{ $contribution->takes_effect_at === null
                                            ? __('Merging into :x once the owner approves', ['x' => $contribution->keeper?->title ?? __('another title')])
                                            : __('Merging into :x :y', ['x' => $contribution->keeper?->title ?? __('another title'), 'y' => $contribution->takes_effect_at->isoFormat('lll')]) }}
                                    @else
                                        {{ $contribution->takes_effect_at === null
                                            ? __('Waits for the owner')
                                            : __('Deleting :x', ['x' => $contribution->takes_effect_at->isoFormat('lll')]) }}
                                    @endif
                                </span>
                            </div>

                            <p class="text-xs text-secondary">{{ __('Asked by :x', ['x' => $contribution->user?->username ?? __('Unknown')]) }}</p>

                            @if ($contribution->titleDuplicates->isNotEmpty())
                                <x-title-duplicates :duplicates="$contribution->titleDuplicates" />
                            @endif

                            @if (filled($contribution->note))
                                <p class="text-sm whitespace-pre-line" style="word-break: break-word;">{{ $contribution->note }}</p>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    @endif

    @if ($this->deletedTitles->isNotEmpty())
        <section class="xl:safe-area-inset">
            <h2 class="pl-4 pr-4 text-lg font-bold">{{ __('Deleted') }}</h2>

            <div class="pl-4 pr-4">
                @foreach ($this->deletedTitles as $anime)
                    <article class="flex items-center gap-3 pt-3 pb-3 border-b border-primary" wire:key="deleted-{{ $anime->id }}">
                        <x-edit.thumbnail :url="\App\Support\EntryPresentation::firstImage($anime, \App\Enums\MediaCollection::Poster, 'anime_poster')" class="w-10 h-14" :is-blurred="\App\Support\EntryPresentation::isAboveViewerTvRating($anime)" />

                        <div class="flex flex-col flex-1 min-w-0 gap-1">
                            <div class="flex flex-wrap items-baseline gap-x-2">
                                <p class="text-sm font-semibold">{{ $anime->title }}</p>

                                @if (\App\Support\EntryPresentation::isAboveViewerTvRating($anime))
                                    <x-staff.nsfw-badge />
                                @endif

                                <time class="text-sm text-secondary" datetime="{{ $anime->deleted_at->toIso8601String() }}" title="{{ $anime->deleted_at->toDayDateTimeString() }}">
                                    {{ $anime->titleMerge !== null
                                        ? __('Merged into :x :y', ['x' => $anime->keeper?->title ?? __('another title'), 'y' => $anime->deleted_at->diffForHumans()])
                                        : __('Deleted :x', ['x' => $anime->deleted_at->diffForHumans()]) }}
                                </time>
                            </div>

                            @if ($anime->deleteContribution !== null)
                                <p class="text-xs text-secondary">{{ __('By :x', ['x' => $anime->deleteContribution->user?->username ?? __('Unknown')]) }}</p>

                                @if ($anime->deleteContribution->titleDuplicates->isNotEmpty())
                                    <x-title-duplicates :duplicates="$anime->deleteContribution->titleDuplicates" />
                                @endif

                                @if (filled($anime->deleteContribution->note))
                                    <p class="text-sm whitespace-pre-line" style="word-break: break-word;">{{ $anime->deleteContribution->note }}</p>
                                @endif
                            @endif
                        </div>

                        <div class="flex shrink-0 gap-4 text-sm">
                            <x-simple-link href="{{ route('anime.history', $anime) }}" wire:navigate>{{ __('History') }}</x-simple-link>
                            @if ($anime->titleMerge !== null)
                                <button type="button" class="text-tint cursor-pointer hover:underline" wire:click="startRestore({{ $anime->id }}, {{ $anime->titleMerge->id }})">{{ __('Undo Merge') }}</button>
                            @else
                                <button type="button" class="text-tint cursor-pointer hover:underline" wire:click="startRestore({{ $anime->id }})">{{ __('Restore') }}</button>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>

            <div class="mt-4 pl-4 pr-4">
                {{ $this->deletedTitles->links() }}
            </div>
        </section>
    @endif

    @if (!empty($this->deletedEntries['waiting']) || !empty($this->deletedEntries['deleted']))
        <section class="mt-6 xl:safe-area-inset">
            <h2 class="pl-4 pr-4 text-lg font-bold">{{ __('Other Entries') }}</h2>

            <div class="pl-4 pr-4">
                @foreach ([...$this->deletedEntries['waiting'], ...$this->deletedEntries['deleted']] as $deletedEntry)
                    <article class="flex items-center gap-3 pt-3 pb-3 border-b border-primary" wire:key="entry-{{ $deletedEntry['key'] }}">
                        <div class="flex flex-col flex-1 min-w-0 gap-1">
                            <div class="flex flex-wrap items-baseline gap-x-2">
                                <p class="text-sm font-semibold">{{ $deletedEntry['name'] }}</p>
                                <span class="text-sm text-secondary">{{ $deletedEntry['state'] }}</span>
                            </div>

                            @if ($deletedEntry['detail'] !== null)
                                <p class="text-xs text-secondary">{{ $deletedEntry['detail'] }}</p>
                            @endif

                            @if (filled($deletedEntry['note']))
                                <p class="text-sm whitespace-pre-line" style="word-break: break-word;">{{ $deletedEntry['note'] }}</p>
                            @endif
                        </div>

                        <x-simple-link class="shrink-0 text-sm" href="{{ $deletedEntry['editURL'] }}" wire:navigate>{{ __('Open') }}</x-simple-link>
                    </article>
                @endforeach
            </div>
        </section>
    @endif

    <x-dialog-modal model="isRestoring" maxWidth="md">
        <x-slot:title>
            {{ $undoingMergeID === null ? __('Restore Title') : __('Undo Merge') }}
        </x-slot:title>

        <x-slot:content>
            <div class="flex flex-col gap-4 pt-4 pb-4 pl-4 pr-4">
                <p class="text-sm">
                    {{ $undoingMergeID === null
                        ? __('The title shows everywhere again with the libraries, ratings and links it had when it was deleted.')
                        : __('The title shows everywhere again, and the libraries, ratings, favorites, reminders, notes, watched episodes and IDs the merge moved go back to it.') }}
                </p>

                <div>
                    <label class="block text-sm font-semibold mb-2" for="restore-note">{{ __('Note') }}</label>

                    <x-textarea id="restore-note" rows="3" maxlength="1000" placeholder="{{ __('Why should it come back?') }}" wire:model="note" />

                    <x-input-error for="note" class="mt-1" />
                </div>

                <x-auth.identity-confirmation :methods="$this->identityMethods" :method="$this->identityMethod" focus-on="confirming-restore">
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
                {{ $undoingMergeID === null ? __('Restore') : __('Undo Merge') }}
            </x-button>
        </x-slot:footer>
    </x-dialog-modal>
</div>
