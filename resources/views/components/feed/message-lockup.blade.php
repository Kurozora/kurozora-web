@props(['feedMessage', 'isDetailPage' => false, 'threadParentId' => null, 'isThreadParent' => false, 'isOnProfile' => false])

@php
    $authUser = auth()->user();
    $isSimpleReShareEnvelope = $feedMessage->is_reshare
        && trim((string) $feedMessage->content) === ''
        && $feedMessage->parentMessage !== null;
    $displayMessage = $isSimpleReShareEnvelope ? $feedMessage->parentMessage : $feedMessage;

    $resharer = $isSimpleReShareEnvelope ? $feedMessage->user : null;
    $isSelfReShare = $resharer && $authUser && $resharer->id === $authUser->id;

    $isQuoteReShare = $displayMessage->is_reshare
        && trim((string) $displayMessage->content) !== ''
        && $displayMessage->parentMessage;
    $quoteParent = $isQuoteReShare ? $displayMessage->parentMessage : null;

    $isReplyInViewedThread = $threadParentId !== null && (int) $displayMessage->parent_feed_message_id === (int) $threadParentId;
    $replyParent = $displayMessage->isReply() && !$isReplyInViewedThread && !$isThreadParent ? $displayMessage->parentMessage : null;

    $articleClasses = 'relative flex flex-col pr-4 pl-4 pb-2'
        . ($replyParent ? ' pt-2' : ' pt-4')
        . ($isThreadParent ? '' : ' border-b border-primary');

    $totalHearts = (int) $displayMessage->hearts_count;
    $isHearted = $authUser && $authUser->getCurrentHeartValueFor($displayMessage) == \App\Enums\FeedVoteType::Heart;
    $isReShared = (bool) $displayMessage->isReShared;
    $isBookmarked = (bool) $displayMessage->isBookmarked;
    $isMuted = $authUser?->hasMutedConversation($displayMessage) ?? false;
    $isAuthorMuted = $authUser?->hasMuted($displayMessage->user) ?? false;
    $reSharesCount = (int) $displayMessage->re_shares_count;
    $canReply = $displayMessage->canBeRepliedToBy($authUser);
    $canReShare = $displayMessage->canBeReShared();
    $canEdit = $authUser?->can('update', $displayMessage) ?? false;
    $canDelete = $authUser?->can('delete', $displayMessage) ?? false;
    $linkPreview = $displayMessage->linkPreview;
    $hasLinkPreview = $linkPreview && ($linkPreview->title || $linkPreview->media_url || $linkPreview->embed_html);
    $lockup = [
        'id' => $displayMessage->id,
        'content' => (string) $displayMessage->content,
        'mentions' => $displayMessage->candidateMentionsForClient(),
        'glyphs' => $displayMessage->glyphsForClient(),
        'hashtagIcons' => $displayMessage->hashtagIconsForClient(),
        'hasLinkPreview' => $hasLinkPreview,
        'hearted' => $isHearted,
        'hearts' => $totalHearts,
        'reshared' => $isReShared,
        'reshares' => $reSharesCount,
        'own' => $canEdit,
        'pinned' => (bool) $displayMessage->is_pinned,
        'authenticated' => $authUser !== null,
        'author' => [
            'id' => $displayMessage->user->id,
            'name' => $displayMessage->user->username,
            'followed' => (bool) $displayMessage->user->isFollowed,
            'blocked' => (bool) $displayMessage->user->isBlocked,
            'muted' => $isAuthorMuted,
        ],
        'bookmarked' => $isBookmarked,
        'muted' => $isMuted,
        'detailsUrl' => route('feed.details', $displayMessage),
        'shareUrl' => route('feed.share', $displayMessage),
        'signInUrl' => route('sign-in'),
    ];
@endphp

@if ($replyParent)
    <x-feed.message-lockup :feed-message="$replyParent" :is-thread-parent="true" />
@endif

<article
    {{ $attributes->merge(['class' => $articleClasses]) }}
    x-data="feedMessageLockup({{ Js::from($lockup) }})"
    x-on:feed-message-hearted.window="syncHeart($event.detail)"
    x-on:feed-message-reshared.window="syncReShare($event.detail)"
    x-on:feed-message-pinned.window="syncPin($event.detail)"
    x-on:feed-message-edited.window="syncEdit($event.detail)"
    x-on:feed-message-deleted.window="syncDelete($event.detail)"
    x-on:user-followed.window="syncFollow($event.detail)"
    x-on:user-blocked.window="syncBlock($event.detail)"
    x-on:user-muted.window="syncAuthorMute($event.detail)"
    x-on:feed-message-muted.window="syncMute($event.detail)"
    x-on:feed-message-bookmarked.window="syncBookmark($event.detail)"
    x-on:user-actions-failed.window="busy = false"
    x-show="!deleted"
    role="article"
    tabindex="0"
>
    @if (!$isDetailPage)
        <a class="absolute top-0 left-0 w-full h-full" href="{{ route('feed.details', $displayMessage) }}" wire:navigate.hover></a>
    @endif

    @if ($resharer)
    <a
        class="relative flex items-center gap-1 mb-1 ml-12 pl-2 text-xs text-secondary hover:underline z-10"
        href="{{ route('profile.details', $resharer) }}"
        wire:navigate.hover
    >
        @svg('square_and_arrow_up_on_square_fill', 'fill-current', ['width' => '12'])

        <span>{{ $isSelfReShare ? __('You reposted') : __('Reposted by :user', ['user' => '@' . $resharer->slug]) }}</span>
    </a>
    @endif

    <div class="flex flex-row gap-2">
        @if ($isThreadParent)
            <div class="relative flex flex-col items-center w-12 shrink-0">
                <x-profile-image-view class="w-12 h-12 shrink-0" :user="$displayMessage->user" />
                <div class="grow border-l border-primary -mb-2"></div>
            </div>
        @else
            <x-profile-image-view class="w-12 h-12" :user="$displayMessage->user" />
        @endif

        <div class="flex flex-col w-full">
            <div class="flex gap-2 justify-between items-baseline w-full">
                <div class="relative flex gap-1">
                    <a
                        class="inline-flex items-center font-semibold whitespace-nowrap overflow-hidden"
                        href="{{ route('profile.details', $displayMessage->user) }}"
                        wire:navigate
                    >
                        {{ $displayMessage->user->username }}
                    </a>

                    <x-user.badge-shelf :user="$displayMessage->user" />
                </div>

                <div class="flex items-center gap-2 text-sm text-secondary whitespace-nowrap">
                    @if ($isOnProfile)
                        <span
                            class="relative"
                            title="{{ __('Pinned') }}"
                            x-show="pinned"
                            @if (!$displayMessage->is_pinned) style="display: none;" @endif
                        >
                            @svg('pin_fill', 'fill-current', ['width' => '12', 'aria-hidden' => 'true'])
                            <span class="sr-only">{{ __('Pinned') }}</span>
                        </span>
                    @endif

                    @if (!$canReShare)
                        <span class="relative" title="{{ __('Only followers can see this post') }}">
                            @svg('person_fill', 'fill-current', ['width' => '12', 'aria-hidden' => 'true'])
                            <span class="sr-only">{{ __('Only followers can see this post') }}</span>
                        </span>
                    @endif

                    <a class="relative hover:underline" title="{{ $displayMessage->created_at }}"
                       href="{{ route('feed.details', $displayMessage) }}" wire:navigate>{{ $displayMessage->created_at->shortAbsoluteDiffForHumans() }}</a>
                </div>
            </div>

            <div class="relative flex">
                <a
                    class="inline-flex items-center text-sm text-secondary whitespace-nowrap overflow-hidden hover:underline"
                    href="{{ route('profile.details', $displayMessage->user) }}"
                    wire:navigate.hover
                >
                    {{ '@' . $displayMessage->user->slug }}
                </a>
            </div>

            <div
                class="relative w-full max-w-prose pointer-events-none"
                x-data="{ blurred: {{ Js::from($displayMessage->is_spoiler || $displayMessage->is_nsfw) }} }"
                x-bind:style="blurred && { minHeight: '2.25rem' }"
            >
                <button
                    class="absolute inset-0 flex items-center justify-center pl-2 pr-2 pt-2 pb-2 backdrop-blur-sm bg-tertiary text-sm rounded-md text-center pointer-events-auto"
                    x-show="blurred"
                    x-on:click="blurred = false"
                    @if (!($displayMessage->is_spoiler || $displayMessage->is_nsfw)) style="display: none;" @endif
                >
                    @if ($displayMessage->is_spoiler && !$displayMessage->is_nsfw)
                        <p>{{ __('This post contains spoilers. Click to view.') }}</p>
                    @elseif (!$displayMessage->is_spoiler && $displayMessage->is_nsfw)
                        <p>{{ __('This post is NSFW. Click to view.') }}</p>
                    @elseif ($displayMessage->is_spoiler && $displayMessage->is_nsfw)
                        <p>{{ __('This post is NSFW and contains spoilers. Click to view.') }}</p>
                    @endif
                </button>

                <div
                    class="pointer-events-none"
                    style="white-space: pre-wrap; overflow-wrap: break-word;"
                    x-html="displayContent"
                ></div>

                @if ($hasLinkPreview)
                    <div class="pointer-events-auto">
                        {!! $linkPreview->render() !!}
                    </div>
                @endif

                @if ($displayMessage->poll)
                    <x-feed.poll class="mt-2 pointer-events-auto" :feed-message="$displayMessage" />
                @endif

                @if ($quoteParent)
                    <a class="relative flex flex-col mt-2 p-3 border border-primary rounded-lg bg-secondary hover:bg-tertiary pointer-events-auto"
                       href="{{ route('feed.details', $quoteParent) }}"
                       wire:navigate.hover>
                        <div class="flex items-center gap-2 mb-1">
                            <x-user.avatar class="w-6" :user="$quoteParent->user" />

                            <span class="font-semibold text-sm">{{ $quoteParent->user->username }}</span>
                            <span class="text-xs text-secondary">{{ '@' . $quoteParent->user->slug }}</span>
                            <span class="text-xs text-secondary">·</span>
                            <span class="text-xs text-secondary">{{ $quoteParent->created_at->shortAbsoluteDiffForHumans() }}</span>
                        </div>

                        <div class="text-sm" style="white-space: pre-wrap; overflow-wrap: break-word;">{{ $quoteParent->content }}</div>
                    </a>
                @endif
            </div>

            <div class="flex gap-2 justify-between w-full">
                <div class="relative flex justify-between">
                    <x-square-button
                        :class="$canReply ? '' : 'opacity-50'"
                        :title="$canReply ? __('Reply') : __('You can’t reply to this post')"
                        :disabled="!$canReply"
                        x-on:click="reply()"
                    >
                        @svg('bubble_left_and_bubble_right_fill', 'fill-current', ['width' => '18'])
                        <p class="ml-2 mr-2">{{ $displayMessage->replies_count ?: '' }}</p>
                    </x-square-button>

                    <div class="relative">
                        <x-dropdown id="feed-message-re-share-{{ $displayMessage->id }}" align="left" width="48" :overflow="false" contentClasses="bg-secondary p-1" :auto-placement="true">
                            <x-slot:trigger>
                                <x-square-button
                                    :class="$canReShare ? ($isReShared ? 'text-tint' : '') : 'opacity-50'"
                                    x-bind:class="{ 'text-tint': reshared }"
                                    x-bind:style="reshared ? { color: 'var(--tint-color)' } : {}"
                                    :title="$canReShare ? __('Repost') : __('You can’t repost a post for followers')"
                                    :disabled="!$canReShare"
                                >
                                    @svg('square_and_arrow_up_on_square_fill', 'fill-current', ['width' => '18'])

                                    <p class="ml-2 mr-2" x-text="reshares || ''">{{ $reSharesCount ?: '' }}</p>
                                </x-square-button>
                            </x-slot:trigger>

                            <x-slot:content>
                                <x-feed.re-share-items :feed-message="$displayMessage" :re-shared="$isReShared" />
                            </x-slot:content>
                        </x-dropdown>
                    </div>

                    <x-square-button
                        :class="$isHearted ? 'text-tint' : ''"
                        x-bind:class="{ 'text-tint': hearted }"
                        x-bind:style="hearted ? { color: 'var(--tint-color)' } : {}"
                        :title="$isHearted ? __('Unlike') : __('Like')"
                        x-bind:title="hearted ? {{ Js::from(__('Unlike')) }} : {{ Js::from(__('Like')) }}"
                        x-on:click="heart()"
                    >
                        <span class="relative inline-flex">
                            <x-feed.heart-burst />

                            <span
                                class="inline-flex"
                                data-heart-burst-heart
                                x-bind:style="bursting ? { animation: 'heart-burst-heart 1000ms cubic-bezier(.17, .89, .32, 1.49) both' } : {}"
                            >
                                @svg('heart_fill', 'fill-current', ['width' => '18'])
                            </span>
                        </span>

                        <p class="ml-2 mr-2" x-text="hearts || ''">{{ $totalHearts ?: '' }}</p>
                    </x-square-button>
                </div>

                <div class="relative flex">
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
                            @svg('bookmark', 'fill-current', ['width' => '18'])
                        </span>

                        <span x-show="bookmarked" @if (!$isBookmarked) style="display: none;" @endif>
                            @svg('bookmark_fill', 'fill-current', ['width' => '18'])
                        </span>
                    </x-square-button>

                    {{-- More Options --}}
                    <x-dropdown id="feed-message-menu-{{ $displayMessage->id }}" align="right" width="48" :overflow="false" contentClasses="bg-secondary p-1" :auto-placement="true">
                        <x-slot:trigger>
                            <x-square-button
                                title="{{ __('More') }}"
                            >
                                @svg('ellipsis', 'fill-current', ['width' => '18'])
                            </x-square-button>
                        </x-slot:trigger>

                        <x-slot:content>
                            <x-feed.message-menu
                                :feed-message="$displayMessage"
                                :own="$canEdit"
                                :can-delete="$canDelete"
                                :can-reply="$canReply"
                                :can-re-share="$canReShare"
                                :hearted="$isHearted"
                                :re-shared="$isReShared"
                                :is-bookmarked="$isBookmarked"
                                :is-muted="$isMuted"
                                :is-author-muted="$isAuthorMuted"
                            />
                        </x-slot:content>
                    </x-dropdown>
                </div>
            </div>
        </div>
    </div>
</article>
