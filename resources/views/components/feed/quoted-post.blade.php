@props(['post'])

@php
    $contentWarning = $post->contentWarningFor(auth()->user());
    [$text, $imageURLs] = \App\Models\Post::splitImages($post->maskedContent());
    $text = trim($text);
    $lineLimit = $imageURLs === [] ? 5 : 4;

    // The title of the cover takes the place of a missing text.
    if ($text === '' && $imageURLs === []) {
        $text = (string) $contentWarning;
    }
@endphp

<div {{ $attributes }} x-data="{ isCovered: @js($contentWarning !== null) }">
    <div class="flex items-center mb-1 min-w-0 whitespace-nowrap">
        <x-user.avatar class="w-5" :user="$post->user" />

        <span class="ml-2 min-w-0 font-bold overflow-hidden text-ellipsis">{{ $post->user->username }}</span>

        <div class="min-w-0 pointer-events-none" style="flex-shrink: 10;">
            <x-user.badge-shelf :user="$post->user" />
        </div>

        <span class="min-w-0 text-secondary overflow-hidden text-ellipsis" style="flex-shrink: 1000;">{{ '@' . $post->user->slug }}</span>
        <span class="shrink-0 ml-1 text-secondary">· {{ $post->shortAge() }}</span>
    </div>

    <div class="flex items-start gap-2">
        @if ($imageURLs !== [])
            <div class="relative shrink-0 w-24 h-24 rounded-lg overflow-hidden bg-secondary">
                <img class="w-full h-full object-cover" src="{{ \App\Support\GifProxyUrl::display($imageURLs[0]) }}" alt="" loading="lazy" draggable="false">

                <span class="absolute inset-0 flex items-center justify-center font-bold text-white {{ count($imageURLs) > 1 ? 'bg-black/40' : '' }}">{{ count($imageURLs) > 1 ? '+' . count($imageURLs) - 1 : '' }}</span>

                @if ($contentWarning !== null)
                    <div x-show="isCovered" x-on:click.capture.prevent.stop="isCovered = false">
                        <x-feed.post-cover :warning="$contentWarning" />
                    </div>
                @endif
            </div>
        @endif

        @if ($text !== '')
            <div class="flex-1 min-w-0" style="overflow: hidden; overflow-wrap: break-word; {{ $contentWarning === null ? 'display: -webkit-box; -webkit-box-orient: vertical; -webkit-line-clamp: ' . $lineLimit . ';' : 'max-height: ' . $lineLimit * 1.5 . 'rem;' }}">
                <x-text-cover :title="$contentWarning" is-named><span style="white-space: pre-wrap;">{{ $text }}</span></x-text-cover>
            </div>
        @endif
    </div>
</div>
