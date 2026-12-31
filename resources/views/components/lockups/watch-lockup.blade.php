@props(['watchLink'])

@php
    $provider = $watchLink->provider;
    $logo = $provider->getFirstMedia(\App\Enums\MediaCollection::Logo);
    $logoSrcset = $logo?->srcset();
@endphp

<div {{ $attributes->merge(['class' => 'relative flex items-center gap-2 shrink-0']) }}>
    <x-picture class="w-16 h-16 shrink-0 overflow-hidden" style="border-radius: 26%;">
        <img class="w-full h-full object-cover lazyload" data-sizes="auto" data-src="{{ $logo?->getFullUrl() ?? asset('images/placeholders/studio_profile.webp') }}" @if ($logoSrcset) data-srcset="{{ $logoSrcset }}" @endif alt="{{ __(':x Logo', ['x' => $provider->original_name]) }}" width="64" height="64">
    </x-picture>

    <div>
        <p class="font-semibold whitespace-nowrap">{{ $provider->original_name }}</p>

        <p class="text-sm text-secondary whitespace-nowrap" title="{{ localized_list($watchLink->country_names) }}">{{ $watchLink->country_summary ?? __('Varies by country') }}</p>
    </div>

    <a class="absolute top-0 left-0 w-full h-full no-external-icon" href="{{ $watchLink->url }}" target="_blank" rel="nofollow noopener" title="{{ __('Watch on :x', ['x' => $provider->original_name]) }}" aria-label="{{ __('Watch on :x', ['x' => $provider->original_name]) }}"></a>
</div>
