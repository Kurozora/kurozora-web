<div>
    <div class="xl:safe-area-inset">
        <x-input-error for="queue" class="mb-2 pl-4 pr-4" />
    </div>

    @if ($changes->isNotEmpty())
        <section class="xl:safe-area-inset">
            <div class="pl-4 pr-4">
                @foreach ($changes as $change)
                    <article class="pt-4 pb-4 border-b border-primary" wire:key="change-{{ $change->id }}">
                        <div class="flex flex-wrap items-baseline gap-x-2 gap-y-1">
                            @if ($formatter->titleUrl($change->contribution) !== null)
                                <x-simple-link class="text-sm font-semibold" href="{{ $formatter->titleUrl($change->contribution) }}" wire:navigate>{{ $formatter->entryName($change->contribution) }}</x-simple-link>
                            @else
                                <p class="text-sm font-semibold">{{ __('Unknown Title') }}</p>
                            @endif

                            <time class="text-sm text-secondary" datetime="{{ $change->created_at->toIso8601String() }}" title="{{ $change->created_at->toDayDateTimeString() }}">{{ $change->created_at->diffForHumans() }}</time>
                        </div>

                        @if (filled($change->contribution->note))
                            <p class="mt-2 text-sm whitespace-pre-line">{{ $change->contribution->note }}</p>
                        @endif

                        <x-contributions.source-line :contribution="$change->contribution" :formatter="$formatter" :unreliable-sources="$unreliableSources" />

                        <dl class="mt-3">
                            <dt class="text-xs font-semibold text-secondary">{{ $formatter->fieldName($change->contribution, $change) }}</dt>

                            <x-contribution-change-values
                                :text-diff="$formatter->textDiff($change->contribution, $change, $formatter->currentValue($change), $change->new_value)"
                                :old-value="$formatter->value($change->contribution, $change, $formatter->currentValue($change))"
                                :new-value="$formatter->value($change->contribution, $change, $change->new_value)"
                                :is-removal="$change->isRemoval()"
                                :old-images="$formatter->imageUrls($change->contribution, $change, $formatter->currentValue($change))"
                                :new-images="$formatter->imageUrls($change->contribution, $change, $change->new_value)"
                            />
                        </dl>

                        <x-contributions.lyrics-review-link :change="$change" />

                        @unless (isset(\App\Services\CommunityReviewService::THRESHOLDS[$change->risk->value]))
                            <p class="mt-2 text-xs text-secondary">{{ __('Staff decide this change. Your review helps them.') }}</p>
                        @endunless

                        <div class="flex items-center gap-4 mt-3">
                            <button type="button" class="text-sm font-semibold text-tint cursor-pointer hover:underline" wire:click="approve({{ $change->id }})" wire:loading.attr="disabled">{{ __('Approve') }}</button>
                            <button type="button" class="text-sm text-secondary cursor-pointer hover:text-primary" wire:click="startRejecting({{ $change->id }})">{{ __('Reject') }}</button>
                        </div>
                    </article>
                @endforeach
            </div>

            <div class="mt-4 pl-4 pr-4">
                {{ $changes->links() }}
            </div>
        </section>
    @else
        <x-empty-state :heading="__('Nothing to Review')" :description="__('When people suggest changes, you can review them here.')" />
    @endif

    <x-dialog-modal model="isRejecting" maxWidth="md">
        <x-slot:title>
            {{ __('Reject') }}
        </x-slot:title>

        <x-slot:content>
            <div class="pt-4 pb-4 pl-4 pr-4 space-y-4">
                <p class="text-sm">{{ __('The author sees your reason if the change is rejected.') }}</p>

                <div>
                    <label class="block text-sm font-semibold mb-2" for="community-reject-note">{{ __('Reason') }}</label>

                    <x-textarea id="community-reject-note" rows="3" maxlength="1000" placeholder="{{ __('What’s wrong with it?') }}" wire:model.live.debounce.250ms="note" />

                    <x-input-error for="note" class="mt-1" />
                </div>
            </div>
        </x-slot:content>

        <x-slot:footer>
            <x-outlined-button wire:click="$set('isRejecting', false)">
                {{ __('Cancel') }}
            </x-outlined-button>

            <x-danger-button class="ml-2" wire:click="reject" wire:loading.attr="disabled" :disabled="trim($note) === ''">
                {{ __('Reject') }}
            </x-danger-button>
        </x-slot:footer>
    </x-dialog-modal>
</div>
