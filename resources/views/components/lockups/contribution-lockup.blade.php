@props(['contribution', 'formatter', 'canRevert' => false])

<article {{ $attributes->merge(['class' => 'pt-4 pb-4 border-b border-primary']) }}>
    <div class="flex flex-wrap items-baseline gap-x-2 gap-y-1">
        @if ($contribution->user)
            <x-simple-link class="text-sm font-semibold" href="{{ route('profile.details', $contribution->user) }}" wire:navigate>{{ $formatter->authorName($contribution) }}</x-simple-link>
        @else
            <p class="text-sm font-semibold">{{ $formatter->authorName($contribution) }}</p>
        @endif

        <p class="text-sm text-secondary">{{ $formatter->kindName($contribution) }}</p>

        <time class="text-sm text-secondary" datetime="{{ $contribution->created_at->toIso8601String() }}" title="{{ $contribution->created_at->toDayDateTimeString() }}">{{ $contribution->created_at->diffForHumans() }}</time>
    </div>

    @if ($contribution->relationLoaded('titleDuplicates') && $contribution->titleDuplicates->isNotEmpty())
        <x-title-duplicates class="mt-2" :duplicates="$contribution->titleDuplicates" />
    @endif

    @if (filled($contribution->note) || filled($contribution->source_url))
        <div class="flex flex-col gap-1 mt-2 text-sm text-secondary" style="word-break: break-word;">
            @if (filled($contribution->note))
                <p class="whitespace-pre-line">{{ $contribution->note }}</p>
            @endif

            @if (filled($contribution->source_url))
                <x-simple-link href="{{ $contribution->source_url }}" target="_blank" rel="nofollow noopener noreferrer">{{ $contribution->source_url }}</x-simple-link>
            @endif
        </div>
    @endif

    @if ($contribution->fieldChanges->isNotEmpty())
        <dl class="flex flex-col gap-3 mt-3">
            @foreach ($contribution->fieldChanges as $change)
                <div>
                    <div class="flex items-baseline justify-between gap-2">
                        <dt class="text-xs font-semibold text-secondary">{{ $formatter->fieldName($contribution, $change) }}</dt>

                        @if ($change->reverted_by_change_id !== null)
                            <p class="text-xs text-secondary">{{ __('Reverted') }}</p>
                        @elseif ($canRevert)
                            <button
                                type="button"
                                class="text-xs text-tint hover:opacity-75 cursor-pointer"
                                x-data
                                x-on:click="$dispatch('change-revert-modal', {{ Js::from(['id' => $change->id]) }})"
                            >
                                {{ __('Revert') }}
                            </button>
                        @endif
                    </div>

                    <x-contribution-change-values
                        :text-diff="$formatter->textDiff($contribution, $change, $change->old_value, $change->new_value)"
                        :old-value="$formatter->value($contribution, $change, $change->old_value)"
                        :new-value="$formatter->value($contribution, $change, $change->new_value)"
                        :is-removal="$change->isRemoval()"
                        :old-images="$formatter->imageUrls($contribution, $change, $change->old_value)"
                        :new-images="$formatter->imageUrls($contribution, $change, $change->new_value)"
                    />
                </div>
            @endforeach
        </dl>
    @endif
</article>
