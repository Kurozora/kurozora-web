@props(['post', 'canReply', 'canRepost', 'isHearted' => false, 'isReposted' => false, 'isBookmarked' => false, 'isDetailPage' => false])

@php
    [$iconWidths, $countClasses, $widths] = $isDetailPage
        ? [['29', '26', '22', '23', '25'], 'ml-1 text-base', ['23.8%', '23.8%', '23.8%', '18.6%', '10%']]
        : [['26', '23', '19', '21', '22'], 'ml-1 text-sm', ['26.5%', '26.5%', '27%', '10%', '10%']];
    $heartsCount = (int) $post->hearts_count;
    $repostsCount = (int) $post->reposts_count;
@endphp

<div {{ $attributes->merge(['class' => 'relative flex items-center', 'style' => 'margin-left: -0.5rem; margin-right: -0.5rem;']) }}>
    <div class="flex" style="width: {{ $widths[0] }};">
        <x-square-button
            :class="$canReply ? '' : 'opacity-50'"
            :title="$canReply ? __('Reply') : __('You can’t reply to this post')"
            :disabled="!$canReply"
            x-on:click="reply()"
        >
            @svg('bubble_left_and_bubble_right', 'fill-current', ['width' => $iconWidths[0]])
            <span class="{{ $countClasses }}">{{ $post->replies_count ?: '' }}</span>
        </x-square-button>
    </div>

    <div class="flex" style="width: {{ $widths[1] }};">
        <x-dropdown id="post-repost-{{ $post->id }}" align="left" width="48" :overflow="false" contentClasses="bg-secondary p-1" :auto-placement="true">
            <x-slot:trigger>
                <x-square-button
                    :class="$canRepost ? ($isReposted ? 'text-tint' : '') : 'opacity-50'"
                    x-bind:class="{ 'text-tint': reposted }"
                    x-bind:style="reposted ? { color: 'var(--tint-color)' } : {}"
                    :title="$canRepost ? __('Repost') : __('You can’t repost a post for followers')"
                    :disabled="!$canRepost"
                >
                    @svg('arrow_2_squarepath', 'fill-current', ['width' => $iconWidths[1]])
                    <span class="{{ $countClasses }}" x-text="reposts || ''">{{ $repostsCount ?: '' }}</span>
                </x-square-button>
            </x-slot:trigger>

            <x-slot:content>
                <x-feed.repost-items :post="$post" :reposted="$isReposted" />
            </x-slot:content>
        </x-dropdown>
    </div>

    <div class="flex" style="width: {{ $widths[2] }};">
        <x-square-button
            :class="$isHearted ? 'text-tint' : ''"
            x-bind:class="{ 'text-tint': hearted }"
            x-bind:style="hearted ? { color: 'var(--tint-color)' } : {}"
            :title="$isHearted ? __('Unlike') : __('Like')"
            x-bind:title="hearted ? {{ Js::from(__('Unlike')) }} : {{ Js::from(__('Like')) }}"
            x-bind:aria-pressed="hearted"
            x-on:click="heart()"
        >
            <span class="relative inline-flex">
                <x-feed.heart-burst />

                <span
                    class="inline-flex"
                    data-heart-burst-heart
                    x-bind:style="bursting ? { animation: 'heart-burst-heart 1000ms cubic-bezier(.17, .89, .32, 1.49) both' } : {}"
                >
                    <span x-show="!hearted" @if ($isHearted) style="display: none;" @endif>
                        @svg('heart', 'fill-current', ['width' => $iconWidths[2]])
                    </span>

                    <span x-show="hearted" @if (!$isHearted) style="display: none;" @endif>
                        @svg('heart_fill', 'fill-current', ['width' => $iconWidths[2]])
                    </span>
                </span>
            </span>

            <span class="{{ $countClasses }}" x-text="hearts || ''">{{ $heartsCount ?: '' }}</span>
        </x-square-button>
    </div>

    <div class="flex" style="width: {{ $widths[3] }};">
        <x-square-button
            :class="$isBookmarked ? 'text-tint' : ''"
            x-bind:class="{ 'text-tint': bookmarked }"
            x-bind:style="bookmarked ? { color: 'var(--tint-color)' } : {}"
            :title="$isBookmarked ? __('Remove Bookmark') : __('Bookmark')"
            x-bind:title="bookmarked ? {{ Js::from(__('Remove Bookmark')) }} : {{ Js::from(__('Bookmark')) }}"
            x-bind:aria-pressed="bookmarked"
            x-on:click="bookmark()"
        >
            <span x-show="!bookmarked" @if ($isBookmarked) style="display: none;" @endif>
                @svg('bookmark', 'fill-current', ['width' => $iconWidths[3]])
            </span>

            <span x-show="bookmarked" @if (!$isBookmarked) style="display: none;" @endif>
                @svg('bookmark_fill', 'fill-current', ['width' => $iconWidths[3]])
            </span>

            @if ($isDetailPage)
                <span class="{{ $countClasses }}" x-text="bookmarks || ''">{{ $post->bookmarks_count ?: '' }}</span>
            @endif
        </x-square-button>
    </div>

    <div class="flex justify-end" style="width: {{ $widths[4] }};">
        <x-square-button :title="__('Share Post')" x-on:click="share()">
            @svg('square_and_arrow_up', 'fill-current', ['width' => $iconWidths[4]])
        </x-square-button>
    </div>
</div>
