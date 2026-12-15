@props(['contribution', 'formatter', 'unreliableSources'])

@php
    $domain = \App\Support\ContributionSourceClassifier::domain($contribution->source_url);
    $unreliableSource = $domain === null ? null : ($unreliableSources[$domain] ?? null);
@endphp

@if ($domain !== null)
    <p class="flex items-baseline gap-2 mt-1 min-w-0 text-sm">
        <span class="shrink-0 text-xs font-semibold text-secondary">{{ $formatter->sourceKindName($contribution) }}</span>
        <a class="text-tint truncate hover:underline" href="{{ $contribution->source_url }}" target="_blank" rel="noopener nofollow ugc">{{ $contribution->source_url }}</a>
    </p>

    @if ($unreliableSource !== null)
        <p class="mt-1 text-xs text-red-500">{{ __(':count of :decided changes from this source were rejected or reverted.', ['count' => $unreliableSource['bad'], 'decided' => $unreliableSource['decided']]) }}</p>
    @endif
@else
    <p class="mt-1 text-xs text-secondary">{{ __('No source') }}</p>
@endif
