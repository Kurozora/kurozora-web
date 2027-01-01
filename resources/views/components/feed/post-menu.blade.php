@props(['post', 'own', 'canDelete', 'canReply', 'canRepost', 'hearted', 'reposted', 'isBookmarked', 'isMuted', 'isAuthorMuted'])

@php
    $author = $post->user;
@endphp

<x-menu.heading>{{ '@' . $author->slug }}</x-menu.heading>

@unless ($own)
    <x-menu.item icon="plus" x-on:click="follow()" x-bind:disabled="busy">
        <span x-text="author.followed ? {{ Js::from(__('Unfollow')) }} : {{ Js::from(__('Follow')) }}">{{ $author->isFollowed ? __('Unfollow') : __('Follow') }}</span>
    </x-menu.item>
@endunless

<x-menu.item icon="person_fill" :href="route('profile.details', $author)" :new-tab="false" wire:navigate.hover>{{ __('Show Profile') }}</x-menu.item>

@auth
    @unless ($own)
        <x-menu.item icon="speaker_slash_fill" x-on:click="muteAuthor()" x-bind:disabled="busy">
            <span x-text="author.muted ? {{ Js::from(__('Unmute')) }} : {{ Js::from(__('Mute')) }}">{{ $isAuthorMuted ? __('Unmute') : __('Mute') }}</span>
        </x-menu.item>

        <x-menu.item icon="hand_raised_fill" x-on:click="openModal('block')">
            <span x-text="author.blocked ? {{ Js::from(__('Unblock')) }} : {{ Js::from(__('Block')) }}">{{ $author->isBlocked ? __('Unblock') : __('Block') }}</span>
        </x-menu.item>

        @can('moderate')
            <x-menu.item icon="clock_badge_questionmark" :href="route('staff.users.show', $author)" :new-tab="false" wire:navigate>{{ __('Manage Timeout') }}</x-menu.item>
        @endcan
    @endunless

    <x-hr class="my-1" />

    @if ($own)
        <template x-if="!pinned">
            <x-menu.item icon="pin_fill" x-on:click="openModal('pin')">{{ __('Pin') }}</x-menu.item>
        </template>

        <template x-if="pinned">
            <x-menu.item icon="pin_slash_fill" x-on:click="openModal('unpin')">{{ __('Unpin') }}</x-menu.item>
        </template>

        <x-menu.item icon="star_fill" x-on:click="highlight()" x-bind:disabled="busy">
            <span x-text="highlighted ? {{ Js::from(__('Remove from Highlights')) }} : {{ Js::from(__('Add to Highlights')) }}">{{ $post->highlighted_at === null ? __('Add to Highlights') : __('Remove from Highlights') }}</span>
        </x-menu.item>
    @endif

    <x-menu.item icon="heart_fill" x-on:click="heart()">
        <span x-text="hearted ? {{ Js::from(__('Unlike')) }} : {{ Js::from(__('Like')) }}">{{ $hearted ? __('Unlike') : __('Like') }}</span>
    </x-menu.item>

    <x-menu.item icon="bookmark_fill" x-on:click="bookmark()">
        <span x-text="bookmarked ? {{ Js::from(__('Remove Bookmark')) }} : {{ Js::from(__('Bookmark')) }}">{{ $isBookmarked ? __('Remove Bookmark') : __('Bookmark') }}</span>
    </x-menu.item>

    <x-menu.item icon="speaker_slash_fill" x-on:click="mute()" x-bind:disabled="busy">
        <span x-text="muted ? {{ Js::from(__('Unmute Conversation')) }} : {{ Js::from(__('Mute Conversation')) }}">{{ $isMuted ? __('Unmute Conversation') : __('Mute Conversation') }}</span>
    </x-menu.item>

    @if ($canReply)
        <x-menu.item icon="bubble_left_and_bubble_right_fill" x-on:click="reply()">{{ __('Reply') }}</x-menu.item>
    @endif

    @if ($canRepost)
        <x-menu.submenu icon="arrow_2_squarepath" :label="__('Repost')">
            <x-feed.repost-items :post="$post" :reposted="$reposted" />
        </x-menu.submenu>
    @endif

    @if ($own)
        <x-menu.item icon="pencil" x-on:click="openModal('edit')">{{ __('Edit') }}</x-menu.item>
    @endif

    @if ($canDelete)
        <x-menu.submenu icon="trash" :label="__('Delete')">
            <x-menu.item icon="trash" x-on:click="openModal('delete')">{{ __('Delete Post') }}</x-menu.item>
        </x-menu.submenu>
    @endif
@endauth

<x-hr class="my-1" />

<x-menu.item icon="bubble_left_and_bubble_right_fill" :href="route('feed.details', $post)" :new-tab="false" wire:navigate.hover>{{ __('Show Replies') }}</x-menu.item>

<x-menu.item icon="document_on_document_fill" x-on:click="copyLink()">{{ __('Copy Link') }}</x-menu.item>

<x-menu.item icon="square_and_arrow_up_fill" x-on:click="share()">{{ __('Share Post') }}</x-menu.item>

@auth
    @unless ($own)
        <x-hr class="my-1" />

        <x-menu.submenu icon="exclamationmark_circle" :label="__('Report')">
            <x-menu.item icon="nosign" x-on:click="markAsSpam()" x-bind:disabled="busy">{{ __('Mark as Spam') }}</x-menu.item>
            <x-menu.item icon="exclamationmark_circle" x-on:click="report()">{{ __('Report Post') }}</x-menu.item>
        </x-menu.submenu>
    @endunless
@endauth
