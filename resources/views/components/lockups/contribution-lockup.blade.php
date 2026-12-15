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
                @php
                    $oldValue = $formatter->value($contribution, $change, $change->old_value);
                    $newValue = $formatter->value($contribution, $change, $change->new_value);
                @endphp

                <div>
                    <dt class="text-xs font-semibold text-secondary">{{ $formatter->fieldName($contribution, $change) }}</dt>

                    <dd class="flex flex-col gap-1 mt-1 text-sm" style="word-break: break-word;">
                        @if ($oldValue !== null)
                            <p class="text-secondary line-through whitespace-pre-line">{{ $oldValue }}</p>
                        @endif

                        @if ($newValue !== null)
                            <p class="whitespace-pre-line">{{ $newValue }}</p>
                        @else
                            <p class="text-secondary">{{ __('None') }}</p>
                        @endif
                    </dd>
                </div>
            @endforeach
        </dl>
    @endif
</article>
