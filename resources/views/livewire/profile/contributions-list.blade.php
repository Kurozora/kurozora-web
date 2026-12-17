<div>
    @if ($progress !== null)
        <div class="mb-2 xl:safe-area-inset">
            <div class="pl-4 pr-4">
                <x-contributions.tier-progress :progress="$progress" />
            </div>
        </div>
    @endif

    <div class="xl:safe-area-inset">
        <x-input-error for="contributions" class="mb-2 pl-4 pr-4" />
    </div>

    @if ($contributions->isNotEmpty())
        <section class="xl:safe-area-inset">
            <div class="pl-4 pr-4">
                @foreach ($contributions as $contribution)
                    <article class="pt-4 pb-4 border-b border-primary" wire:key="contribution-{{ $contribution->id }}">
                        <div class="flex flex-wrap items-baseline gap-x-2 gap-y-1">
                            @if ($formatter->titleUrl($contribution) !== null)
                                <x-simple-link class="text-sm font-semibold" href="{{ $formatter->titleUrl($contribution) }}" wire:navigate>{{ $formatter->entryName($contribution) }}</x-simple-link>
                            @else
                                <p class="text-sm font-semibold">{{ $formatter->entryName($contribution) }}</p>
                            @endif

                            <time class="text-sm text-secondary" datetime="{{ $contribution->created_at->toIso8601String() }}" title="{{ $contribution->created_at->toDayDateTimeString() }}">{{ $contribution->created_at->diffForHumans() }}</time>
                        </div>

                        @if (filled($contribution->note))
                            <p class="mt-2 text-sm whitespace-pre-line">{{ $contribution->note }}</p>
                        @endif

                        <dl class="flex flex-col gap-4 mt-3">
                            @foreach ($contribution->fieldChanges as $change)
                                <div wire:key="change-{{ $change->id }}">
                                    <dt class="flex flex-wrap items-baseline gap-x-2 text-xs">
                                        <span class="font-semibold text-secondary">{{ $formatter->fieldName($contribution, $change) }}</span>
                                        <span class="text-secondary">{{ $formatter->statusName($change) }}</span>
                                    </dt>

                                    <x-contribution-change-values
                                        :text-diff="$formatter->textDiff($contribution, $change, $change->old_value, $change->new_value)"
                                        :old-value="$formatter->value($contribution, $change, $change->old_value)"
                                        :new-value="$formatter->value($contribution, $change, $change->new_value)"
                                        :is-removal="$change->isRemoval()"
                                        :old-images="$formatter->imageUrls($contribution, $change, $change->old_value)"
                                        :new-images="$formatter->imageUrls($contribution, $change, $change->new_value)"
                                    />

                                    @if (filled($change->review_note))
                                        <p class="mt-1 text-xs text-secondary whitespace-pre-line">{{ __('Reason: :x', ['x' => $change->review_note]) }}</p>
                                    @endif

                                    @if ($canWithdraw && $change->status->is($pendingStatus))
                                        <button type="button" class="mt-2 text-sm text-tint cursor-pointer hover:underline" wire:click="withdraw({{ $change->id }})" wire:loading.attr="disabled">{{ __('Withdraw') }}</button>
                                    @endif
                                </div>
                            @endforeach
                        </dl>
                    </article>
                @endforeach
            </div>

            <div class="mt-4 pl-4 pr-4">
                {{ $contributions->links() }}
            </div>
        </section>
    @else
        <x-empty-state :heading="__('No Contributions')" :description="$canWithdraw ? __('Changes you suggest to anime show up here, with whether they went live.') : __('Changes this account suggests show up here.')" />
    @endif
</div>
