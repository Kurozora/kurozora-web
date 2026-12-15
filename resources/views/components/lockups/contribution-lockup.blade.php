@props(['contribution', 'formatter'])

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

    @if ($contribution->fieldChanges->isNotEmpty())
        <dl class="flex flex-col gap-3 mt-3">
            @foreach ($contribution->fieldChanges as $change)
                <div>
                    <dt class="text-xs font-semibold text-secondary">{{ $formatter->fieldName($contribution, $change) }}</dt>

                    <x-contribution-change-values
                        :text-diff="$formatter->textDiff($contribution, $change, $change->old_value, $change->new_value)"
                        :old-value="$formatter->value($contribution, $change, $change->old_value)"
                        :new-value="$formatter->value($contribution, $change, $change->new_value)"
                    />
                </div>
            @endforeach
        </dl>
    @endif
</article>
