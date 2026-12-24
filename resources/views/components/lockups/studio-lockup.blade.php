@props(['studio', 'rank' => null, 'detail' => null, 'isRanked' => false, 'isRow' => true])

@php
    $class = $isRow ? 'lockup-banner' : 'lockup-banner-grid';
    $bannerMedia = $studio->getFirstMedia(\App\Enums\MediaCollection::Banner);
    $bannerUrl = $bannerMedia === null
        ? $studio->getFirstMediaFullUrl(\App\Enums\MediaCollection::Banner())
        : ($bannerMedia->getFullUrl() ?: null);
    $profileMedia = $studio->getFirstMedia(\App\Enums\MediaCollection::Profile);
    $profileUrl = $profileMedia === null
        ? $studio->getFirstMediaFullUrl(\App\Enums\MediaCollection::Profile())
        : ($profileMedia->getFullUrl() ?: null);
    $foundedOn = empty($studio->founded_at) ? null : __('Founded on :x', ['x' => $studio->founded_at->toFormattedDateString()]);
@endphp

<div {{ $attributes->merge(['class' => $class]) }}>
    <x-lockups.banner-tile
        :name="$studio->name"
        :banner-url="$bannerUrl ?? $profileUrl ?? asset('images/placeholders/studio_profile.webp')"
        :banner-media="$bannerMedia ?? $profileMedia"
        :profile-url="$profileUrl"
        :profile-media="$profileMedia"
    />

    <a class="absolute bottom-0 w-full h-full" href="{{ route('studios.details', $studio) }}" wire:navigate></a>

    <div class="relative flex grow mt-2">
        <div class="flex flex-col w-full gap-2 justify-between">
            <div>
                @if ($isRanked)
                    <p class="text-sm leading-tight font-semibold" title="{{ __('Ranked #:x', ['x' => $rank]) }}">{{ __('#:x', ['x' => $rank]) }}</p>
                @endif

                <p class="line-clamp-2" title="{{ $studio->name }}">{{ $studio->name }}</p>

                @if (!empty($detail))
                    <p class="text-sm opacity-75 line-clamp-2">{{ $detail }}</p>
                @elseif (!empty($foundedOn))
                    <p class="text-sm opacity-75 line-clamp-2" title="{{ $foundedOn }}">{{ $foundedOn }}</p>
                @endif
            </div>
        </div>
    </div>
</div>
