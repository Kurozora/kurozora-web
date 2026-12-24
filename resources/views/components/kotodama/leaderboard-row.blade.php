@props(['entry', 'rank'])

<div class="relative flex items-center justify-between rounded-lg border border-primary bg-secondary pt-2 pb-2 pl-4 pr-4">
    <div class="flex items-center gap-3 min-w-0">
        <span class="shrink-0 font-bold text-primary">#{{ $rank }}</span>

        <x-profile-image-view class="w-10 h-10 shrink-0" :user="$entry->user" />

        <span class="font-semibold text-primary truncate">{{ $entry->user?->username }}</span>
    </div>

    <span class="shrink-0 text-sm text-secondary">
        {{ \App\Services\Minigames\Kotodama\ShareGridFormatter::score($entry) }}
        ·
        {{ __(':seconds s', ['seconds' => number_format(($entry->duration_ms ?? 0) / 1000, 1)]) }}
    </span>

    @if($entry->user)
        <a class="absolute top-0 left-0 h-full w-full" href="{{ route('profile.details', $entry->user) }}" wire:navigate></a>
    @endif
</div>
