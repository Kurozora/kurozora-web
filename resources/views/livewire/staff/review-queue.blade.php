<div>
    <div class="xl:safe-area-inset">
        <x-input-error for="queue" class="mb-2 pl-4 pr-4" />
    </div>

    @if ($contributions->isNotEmpty())
        <section class="xl:safe-area-inset">
            <div class="pl-4 pr-4">
                @foreach ($contributions as $contribution)
                    <article class="pt-4 pb-4 border-b border-primary" wire:key="contribution-{{ $contribution->id }}">
                        @php
                            $entryRow = $entryRows[(\Illuminate\Database\Eloquent\Relations\Relation::getMorphedModel($contribution->model_type) ?? $contribution->model_type) . ':' . $contribution->model_id] ?? null;
                        @endphp

                        <div class="flex flex-wrap items-center gap-x-4 gap-y-3">
                            <div class="flex items-center flex-1 gap-3 min-w-64">
                                <x-edit.thumbnail :url="$entryRow['image'] ?? asset('images/placeholders/anime_poster.webp')" :shape="$entryRow['shape'] ?? 'poster'" :is-blurred="$entryRow['isNSFW'] ?? false" />

                                <div class="flex flex-col min-w-0">
                                    <div class="flex flex-wrap items-center gap-x-2">
                                        @if ($formatter->titleUrl($contribution) !== null)
                                            <a class="font-semibold break-words hover:underline" href="{{ $formatter->titleUrl($contribution) }}" wire:navigate>{{ $formatter->entryName($contribution) }}</a>
                                        @else
                                            <p class="font-semibold break-words">{{ $formatter->entryName($contribution) }}</p>
                                        @endif

                                        @if ($entryRow['isNSFW'] ?? false)
                                            <x-staff.nsfw-badge />
                                        @endif
                                    </div>

                                    @if (filled($entryRow['detail'] ?? null))
                                        <p class="text-xs text-secondary break-words">{{ $entryRow['detail'] }}</p>
                                    @endif
                                </div>
                            </div>

                            <a class="flex items-center gap-2 shrink-0" href="{{ route('staff.users.show', $contribution->user) }}" wire:navigate>
                                <x-user.avatar class="w-8 h-8" :user="$contribution->user" />

                                <span class="flex flex-col">
                                    <span class="text-sm hover:underline">{{ $contribution->user->username }}</span>
                                    <time class="text-xs text-secondary" datetime="{{ $contribution->created_at->toIso8601String() }}" title="{{ $contribution->created_at->toDayDateTimeString() }}">{{ $contribution->created_at->diffForHumans() }}</time>
                                </span>
                            </a>
                        </div>

                        <p class="flex flex-wrap gap-x-3 mt-2 text-xs text-secondary">
                            <span>{{ $contribution->user->effectiveContributorTier()->description }}</span>
                            <span>{{ trans_choice('{0} No accepted changes|{1} :count accepted change|[2,*] :count accepted changes', $authorRecords[$contribution->user_id]['accepted'] ?? 0) }}</span>
                            <span>{{ trans_choice('{0} None rejected or reverted|{1} :count rejected or reverted|[2,*] :count rejected or reverted', $authorRecords[$contribution->user_id]['bad'] ?? 0) }}</span>
                        </p>

                        @if (filled($contribution->note))
                            <p class="mt-2 text-sm whitespace-pre-line">{{ $contribution->note }}</p>
                        @endif

                        <x-contributions.source-line :contribution="$contribution" :formatter="$formatter" :unreliable-sources="$unreliableSources" />

                        <dl class="flex flex-col gap-4 mt-3">
                            @foreach ($contribution->fieldChanges as $change)
                                <div wire:key="change-{{ $change->id }}">
                                    <dt class="text-xs font-semibold text-secondary">{{ $formatter->fieldName($contribution, $change) }}</dt>

                                    <x-contribution-change-values
                                        :text-diff="$formatter->textDiff($contribution, $change, $formatter->currentValue($change), $change->new_value)"
                                        :old-value="$formatter->value($contribution, $change, $formatter->currentValue($change))"
                                        :new-value="$formatter->value($contribution, $change, $change->new_value)"
                                        :is-removal="$change->isRemoval()"
                                        :old-images="$formatter->imageUrls($contribution, $change, $formatter->currentValue($change))"
                                        :new-images="$formatter->imageUrls($contribution, $change, $change->new_value)"
                                    />

                                    <x-contributions.lyrics-review-link :change="$change" />

                                    @if (in_array($change->id, $changedSinceIDs, true))
                                        <p class="mt-1 text-xs text-secondary">{{ __('Changed since it was suggested. The author saw “:x”.', ['x' => $formatter->value($contribution, $change, $change->old_value) ?? __('None')]) }}</p>
                                    @endif

                                    @isset($voteSummaries[$change->id])
                                        <p class="mt-1 text-xs text-secondary">{{ __('Community review: :approvals approve and :rejections reject, a net weight of :net.', ['approvals' => $voteSummaries[$change->id]['approvals'], 'rejections' => $voteSummaries[$change->id]['rejections'], 'net' => number_format($voteSummaries[$change->id]['net'] / 100, 1)]) }}</p>
                                    @endisset

                                    @if ($contribution->fieldChanges->count() > 1)
                                        <div class="flex items-center gap-4 mt-2">
                                            <button type="button" class="text-sm font-semibold text-tint cursor-pointer hover:underline" wire:click="approve({{ $contribution->id }}, {{ $change->id }})" wire:loading.attr="disabled">{{ __('Approve') }}</button>
                                            <button type="button" class="text-sm text-secondary cursor-pointer hover:text-primary" wire:click="startRejecting({{ $contribution->id }}, {{ $change->id }})">{{ __('Reject') }}</button>
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </dl>

                        <div class="flex items-center gap-4 mt-4">
                            <button type="button" class="text-sm font-semibold text-tint cursor-pointer hover:underline" wire:click="approve({{ $contribution->id }})" wire:loading.attr="disabled">{{ $contribution->fieldChanges->count() > 1 ? __('Approve All') : __('Approve') }}</button>
                            <button type="button" class="text-sm text-secondary cursor-pointer hover:text-primary" wire:click="startRejecting({{ $contribution->id }})">{{ $contribution->fieldChanges->count() > 1 ? __('Reject All') : __('Reject') }}</button>
                        </div>
                    </article>
                @endforeach
            </div>

            <div class="mt-4 pl-4 pr-4">
                {{ $contributions->links() }}
            </div>
        </section>
    @else
        <x-empty-state :heading="__('No Changes to Review')" :description="__('When people suggest changes, they show up here.')" />
    @endif

    <x-dialog-modal model="isRejecting" maxWidth="md">
        <x-slot:title>
            {{ __('Reject') }}
        </x-slot:title>

        <x-slot:content>
            <div class="pt-4 pb-4 pl-4 pr-4 space-y-4">
                <p class="text-sm">{{ __('The author sees your reason on their contributions.') }}</p>

                <div>
                    <label class="block text-sm font-semibold mb-2" for="review-reject-note">{{ __('Reason') }}</label>

                    <x-textarea id="review-reject-note" rows="3" maxlength="1000" placeholder="{{ __('What’s wrong with it?') }}" wire:model.live.debounce.250ms="note" />

                    <x-input-error for="note" class="mt-1" />
                </div>
            </div>
        </x-slot:content>

        <x-slot:footer>
            <x-outlined-button wire:click="cancel">
                {{ __('Cancel') }}
            </x-outlined-button>

            <x-danger-button class="ml-2" wire:click="reject" wire:loading.attr="disabled" :disabled="trim($note) === ''">
                {{ __('Reject') }}
            </x-danger-button>
        </x-slot:footer>
    </x-dialog-modal>

    <x-dialog-modal model="isConfirmingReplace" maxWidth="md">
        <x-slot:title>
            {{ __('Replace Current Values?') }}
        </x-slot:title>

        <x-slot:content>
            <div class="pt-4 pb-4 pl-4 pr-4 space-y-3">
                <p class="text-sm">{{ __('These fields changed since the change was suggested. Approving replaces their current values.') }}</p>

                <dl class="flex flex-col gap-2">
                    @foreach ($changedSince as $field)
                        <div>
                            <dt class="text-xs font-semibold text-secondary">{{ $field['name'] }}</dt>
                            <dd class="text-sm whitespace-pre-line">{{ $field['value'] }}</dd>
                        </div>
                    @endforeach
                </dl>
            </div>
        </x-slot:content>

        <x-slot:footer>
            <x-outlined-button wire:click="cancel">
                {{ __('Cancel') }}
            </x-outlined-button>

            <x-button class="ml-2" wire:click="confirmReplace" wire:loading.attr="disabled">
                {{ __('Replace') }}
            </x-button>
        </x-slot:footer>
    </x-dialog-modal>
</div>
