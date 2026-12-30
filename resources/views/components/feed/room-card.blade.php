@props(['room', 'isPreview' => false])

@php
    $animeTitle = $room->episode->season?->anime?->title;
    $hasEnded = $room->ended_at !== null;
    $tag = $isPreview ? 'div' : 'a';
@endphp

<{{ $tag }}
    {{ ($attributes ?? new \Illuminate\View\ComponentAttributeBag())->merge(['class' => 'block bg-secondary rounded-xl overflow-hidden']) }}
    style="max-width: 26rem;"
    @unless ($isPreview)
        href="{{ route('rooms.details', $room) }}"
        wire:navigate
    @endunless
>
    <x-lockups.banner-tile
        :name="$animeTitle ?? $room->episode->title"
        :banner-url="$room->episode->getFirstMediaFullUrl(\App\Enums\MediaCollection::Banner()) ?? asset('images/placeholders/episode_banner.webp')"
        :banner-media="$room->episode->getFirstMedia(\App\Enums\MediaCollection::Banner)"
        :is-rounded="false"
    />

    <div class="flex items-center gap-3 pt-3 pr-3 pb-3 pl-3">
        <div class="flex flex-col grow min-w-0">
            <span class="font-semibold">{{ $room->name() }}</span>
            <span class="text-sm text-secondary">{{ $animeTitle ?? $room->episode->title }}</span>
            <span class="text-sm text-secondary">{{ $room->episodeLabel() }}</span>
        </div>

        @if ($hasEnded)
            <span class="shrink-0 text-sm font-semibold text-secondary">{{ __('Ended') }}</span>
        @elseif (!$isPreview)
            <span class="inline-flex items-center justify-center h-8 pl-4 pr-4 shrink-0 bg-tint btn-text-tinted rounded-full text-sm font-semibold">{{ __('Join') }}</span>
        @endif
    </div>
</{{ $tag }}>
