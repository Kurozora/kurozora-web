@props(['post', 'contentWarning' => null, 'card' => null, 'room' => null, 'hasLinkPreview' => false, 'isDetailPage' => false])

@php
    $quotedPost = $post->is_repost && trim((string) $post->content) !== '' ? $post->parentPost : null;
@endphp

<div {{ $attributes->merge(['class' => 'isolate relative w-full max-w-prose pointer-events-none']) }} x-on:click="showGlyph($event)" x-on:keydown.enter="showGlyph($event)">
    @if ($contentWarning !== null)
        <template x-ref="imageCover">
            <x-feed.post-cover :warning="$contentWarning" />
        </template>
    @endif

    <div @if ($contentWarning !== null) x-bind:data-named-cover="namesText" @endif>
        <div
            class="pointer-events-none"
            style="white-space: pre-wrap; overflow-wrap: break-word;"
            x-ref="text"
            x-html="displayContent"
            x-bind:data-large-glyphs="hasLargeGlyphs ? '' : null"
            @unless ($isDetailPage) x-bind:style="isExpanded ? {} : { display: '-webkit-box', '-webkit-box-orient': 'vertical', '-webkit-line-clamp': '8', overflow: 'hidden' }" @endunless
            @if ($contentWarning !== null) data-content-warning="{{ $contentWarning }}" @endif
        ></div>

        @if ($contentWarning !== null)
            <x-text-cover-label
                :title="$contentWarning"
                style="display: none;"
                x-show="namesText"
                x-bind:style="{ visibility: isTextRevealed ? 'hidden' : 'visible' }"
                x-on:click="revealText()"
            />
        @endif
    </div>

    @unless ($isDetailPage)
        <button type="button" class="text-tint pointer-events-auto" style="display: none;" x-show="isTextCut && !isExpanded" x-on:click="isExpanded = true">{{ __('Show more') }}</button>
    @endunless

    <template x-if="sticker !== null">
        <div class="relative w-40 h-40 mt-2 mb-2 pointer-events-auto" role="button" tabindex="0" x-bind:aria-label="sticker.alt" x-bind:data-glyph="sticker.name" x-on:contextmenu.prevent data-post-image>
            <img class="w-full h-full object-contain pointer-events-none" alt="" draggable="false" data-sticker-large x-bind:src="sticker.image" x-bind:data-sticker-effect="sticker.effect">
        </div>
    </template>

    <div x-html="displayImages" @if ($contentWarning !== null) data-content-warning="{{ $contentWarning }}" @endif></div>

    @if ($hasLinkPreview)
        <x-feed.post-attachment :warning="$contentWarning">
            <div @class(['pointer-events-auto' => $post->linkPreview->gifURL() === null])>
                {!! $post->linkPreview->render() !!}
            </div>
        </x-feed.post-attachment>
    @endif

    @if ($room !== null)
        <x-feed.post-attachment :warning="$contentWarning">
            <x-feed.room-card class="mt-2 mb-2 pointer-events-auto" :room="$room" />
        </x-feed.post-attachment>
    @endif

    @if ($post->poll)
        <x-feed.post-attachment :warning="$contentWarning">
            <x-feed.poll class="mt-2 pointer-events-auto" :post="$post" />
        </x-feed.post-attachment>
    @endif

    @if ($post->board)
        <div class="flex flex-col items-start gap-2 mt-2 mb-2 pointer-events-auto">
            <x-feed.post-attachment :warning="$contentWarning">
                <x-feed.board class="w-full" :board="$post->board" :credit="'@' . $post->user->slug" />
            </x-feed.post-attachment>

            <x-tinted-pill-button type="button" color="orange" data-board-action x-on:click="makeBoard({{ Js::from($post->board->forResource()) }}, {{ Js::from(route('feed.index')) }})">
                @svg('rectangle_grid_3x2_fill', 'fill-current', ['width' => '14'])
                {{ __('Make Yours') }}
            </x-tinted-pill-button>
        </div>
    @endif

    @if ($post->recap)
        <div class="flex flex-col items-start gap-2 mt-2 mb-2 pointer-events-auto">
            <x-feed.post-attachment :warning="$contentWarning">
                <x-feed.recap class="w-full" :recap="$post->recap" :title="$post->recap->deck($post->user)->title()" :cards-url="route('feed.recap.cards', $post, false)" />
            </x-feed.post-attachment>

            <x-tinted-pill-button :href="route('feed.recap', $post)" color="orange" wire:navigate>{{ __('View Re:CAP') }}</x-tinted-pill-button>
        </div>
    @endif

    @if ($card !== null)
        <x-feed.post-attachment :warning="$contentWarning">
            <x-share-card class="mt-2 mb-2 pointer-events-auto" :content="$card" :style="$post->card['style']" :is-interactive="true" :is-posted="true" />
        </x-feed.post-attachment>
    @endif

    @if ($quotedPost)
        <x-feed.post-attachment :warning="$contentWarning">
            <a
                class="relative flex flex-col mt-2 border border-primary rounded-2xl hover:bg-tertiary pointer-events-auto"
                href="{{ route('feed.details', $quotedPost) }}"
                wire:navigate.hover
            >
                <x-feed.quoted-post class="p-3" :post="$quotedPost" />
            </a>
        </x-feed.post-attachment>
    @elseif ($post->is_repost && $post->isParentDeleted())
        <x-feed.deleted-post class="mt-2" />
    @endif
</div>
