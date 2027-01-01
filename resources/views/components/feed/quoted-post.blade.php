@props(['post'])

@php
    $contentWarning = $post->contentWarningFor(auth()->user());
@endphp

<div {{ $attributes }}>
    <div class="flex items-center gap-2 mb-1">
        <x-user.avatar class="w-6" :user="$post->user" />

        <span class="font-semibold text-sm">{{ $post->user->username }}</span>
        <span class="text-xs text-secondary">{{ '@' . $post->user->slug }}</span>
        <span class="text-xs text-secondary">·</span>
        <span class="text-xs text-secondary">{{ $post->created_at->shortAbsoluteDiffForHumans() }}</span>
    </div>

    <div class="text-sm" style="overflow-wrap: break-word;" x-data="{ isCovered: @js($contentWarning !== null) }">
        <x-text-cover :title="$contentWarning" is-named><span style="white-space: pre-wrap;">{{ $post->maskedContent() }}</span></x-text-cover>
    </div>
</div>
