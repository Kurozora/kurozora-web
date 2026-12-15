@props(['contribution', 'formatter'])

@php
    $titleUrl = $formatter->titleUrl($contribution);
@endphp

<article {{ $attributes->merge(['class' => 'pt-4 pb-4 border-b border-primary']) }}>
    <div class="flex flex-wrap items-baseline gap-x-2 gap-y-1">
        @if ($titleUrl !== null)
            <x-simple-link class="text-sm font-semibold" href="{{ $titleUrl }}" wire:navigate>{{ $formatter->entryName($contribution) }}</x-simple-link>
        @else
            <p class="text-sm font-semibold">{{ __('Unknown Title') }}</p>
        @endif

        <p class="text-sm text-secondary">{{ $contribution->importRun->importer->description }}</p>

        <time class="text-sm text-secondary" datetime="{{ $contribution->created_at->toIso8601String() }}" title="{{ $contribution->created_at->toDayDateTimeString() }}">{{ $contribution->created_at->diffForHumans() }}</time>
    </div>

    <dl class="flex flex-col gap-4 mt-3">
        @foreach ($contribution->fieldChanges as $change)
            @php
                $currentValue = $formatter->currentValue($change);
            @endphp

            <div
                x-data="suggestionLockup({{ Js::from(['id' => $change->id]) }})"
                x-on:suggestions-updated.window="busy = false"
                x-on:user-actions-failed.window="busy = false"
            >
                <dt class="text-xs font-semibold text-secondary">{{ $formatter->fieldName($contribution, $change) }}</dt>

                <x-contribution-change-values
                    :text-diff="$formatter->textDiff($contribution, $change, $currentValue, $change->new_value)"
                    :old-value="$formatter->value($contribution, $change, $currentValue)"
                    :new-value="$formatter->value($contribution, $change, $change->new_value)"
                    :is-removal="$change->isRemoval()"
                    :old-images="$formatter->imageUrls($contribution, $change, $currentValue)"
                    :new-images="$formatter->imageUrls($contribution, $change, $change->new_value)"
                />

                <div class="flex items-center gap-4 mt-2">
                    <button
                        type="button"
                        class="text-sm font-semibold text-tint hover:opacity-75 cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed"
                        x-bind:disabled="busy"
                        x-on:click="accept()"
                    >
                        {{ __('Accept') }}
                    </button>

                    <button
                        type="button"
                        class="text-sm text-secondary hover:text-primary cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed"
                        x-bind:disabled="busy"
                        x-on:click="dismiss()"
                    >
                        {{ __('Dismiss') }}
                    </button>
                </div>
            </div>
        @endforeach
    </dl>
</article>
