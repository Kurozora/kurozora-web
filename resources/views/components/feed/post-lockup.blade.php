@props(['post', 'isDetailPage' => false, 'threadParentId' => null, 'isThreadParent' => false, 'isOnProfile' => false, 'isConnectedAbove' => false, 'isConnectedBelow' => false])

@php
    $authUser = auth()->user();
    $isSimpleRepostEnvelope = $post->is_repost
        && trim((string) $post->content) === ''
        && $post->parentPost !== null;
    $displayPost = $isSimpleRepostEnvelope ? $post->parentPost : $post;

    $reposter = $isSimpleRepostEnvelope ? $post->user : null;
    $isSelfRepost = $reposter && $authUser && $reposter->id === $authUser->id;

    $isQuoteRepost = $displayPost->is_repost
        && trim((string) $displayPost->content) !== ''
        && $displayPost->parentPost;
    $quoteParent = $isQuoteRepost ? $displayPost->parentPost : null;

    $isReplyInViewedThread = $threadParentId !== null && (int) $displayPost->parent_post_id === (int) $threadParentId;
    $replyParent = $displayPost->isReply() && !$isReplyInViewedThread && !$isThreadParent && !$isConnectedAbove ? $displayPost->parentPost : null;
    $isConnectedBelow = $isConnectedBelow || $isThreadParent;
    $isRepliedPostDeleted = $displayPost->is_reply && $displayPost->isParentDeleted() && !$isThreadParent;

    $articleClasses = 'relative flex flex-col pr-4 pl-4 pb-2'
        . ($replyParent || $isConnectedAbove ? ' pt-2' : ' pt-4')
        . ($isConnectedBelow ? '' : ' border-b border-primary');

    $totalHearts = (int) $displayPost->hearts_count;
    $isHearted = $authUser && $authUser->getCurrentHeartValueFor($displayPost) == \App\Enums\FeedVoteType::Heart;
    $isReposted = (bool) $displayPost->isReposted;
    $isBookmarked = (bool) $displayPost->isBookmarked;
    $isMuted = $authUser?->hasMutedConversation($displayPost) ?? false;
    $isAuthorMuted = $authUser?->hasMuted($displayPost->user) ?? false;
    $repostsCount = (int) $displayPost->reposts_count;
    $canReply = $displayPost->canBeRepliedToBy($authUser);
    $canRepost = $displayPost->canBeReposted();
    $canEdit = $authUser?->can('update', $displayPost) ?? false;
    $canDelete = $authUser?->can('delete', $displayPost) ?? false;
    $showsFollowButton = $isDetailPage && (int) $displayPost->user_id !== $authUser?->id;
    $card = \App\Support\PostCard::contentFor($displayPost);
    $hasAttachment = $displayPost->poll !== null || $displayPost->board !== null || $displayPost->recap !== null || $card !== null;
    $linkPreview = $displayPost->linkPreview;
    $room = $hasAttachment ? null : $displayPost->room;
    $hasLinkPreview = !$hasAttachment && $room === null && $linkPreview && ($linkPreview->title || $linkPreview->media_url || $linkPreview->embed_html);
    $contentWarning = $displayPost->contentWarningFor($authUser);
    $lockup = [
        'id' => $displayPost->id,
        'content' => (string) $displayPost->content,
        'mentions' => $displayPost->candidateMentionsForClient(),
        'glyphs' => $displayPost->glyphsForClient(),
        'hashtagIcons' => $displayPost->hashtagIconsForClient(),
        'hasLinkPreview' => $hasLinkPreview,
        'covered' => $contentWarning !== null,
        'roomLink' => $room === null ? null : $displayPost->last_link,
        'hearted' => $isHearted,
        'hearts' => $totalHearts,
        'reposted' => $isReposted,
        'reposts' => $repostsCount,
        'own' => $canEdit,
        'pinned' => (bool) $displayPost->is_pinned,
        'highlighted' => $displayPost->highlighted_at !== null,
        'authenticated' => $authUser !== null,
        'author' => [
            'id' => $displayPost->user->id,
            'name' => $displayPost->user->username,
            'followed' => (bool) $displayPost->user->isFollowed,
            'blocked' => (bool) $displayPost->user->isBlocked,
            'muted' => $isAuthorMuted,
        ],
        'bookmarked' => $isBookmarked,
        'muted' => $isMuted,
        'detailsUrl' => route('feed.details', $displayPost),
        'shareTitle' => Str::limit($displayPost->contentWithoutSpoilersFor($authUser), 100) . ' - ' . $displayPost->user->username,
        'signInUrl' => route('sign-in'),
    ];
@endphp

@if ($replyParent)
    <x-feed.post-lockup :post="$replyParent" :is-thread-parent="true" />
@endif

<article
    {{ $attributes->merge(['class' => $articleClasses]) }}
    x-data="postLockup({{ Js::from($lockup) }})"
    x-on:post-hearted.window="syncHeart($event.detail)"
    x-on:post-reposted.window="syncRepost($event.detail)"
    x-on:post-pinned.window="syncPin($event.detail)"
    x-on:post-highlighted.window="syncHighlight($event.detail)"
    x-on:post-edited.window="syncEdit($event.detail)"
    x-on:post-deleted.window="syncDelete($event.detail)"
    x-on:user-followed.window="syncFollow($event.detail)"
    x-on:user-blocked.window="syncBlock($event.detail)"
    x-on:user-muted.window="syncAuthorMute($event.detail)"
    x-on:post-muted.window="syncMute($event.detail)"
    x-on:post-bookmarked.window="syncBookmark($event.detail)"
    @if (!$isDetailPage)
        x-on:post-marked-as-spam.window="syncDelete($event.detail)"
    @endif
    x-on:user-actions-failed.window="busy = false"
    x-show="!deleted"
    role="article"
    tabindex="0"
>
    @if (!$isDetailPage)
        <a class="absolute top-0 left-0 w-full h-full" href="{{ route('feed.details', $displayPost) }}" data-post-link wire:navigate.hover></a>
    @endif

    @if ($isRepliedPostDeleted)
        <x-feed.deleted-post class="mb-4" />
    @endif

    @if ($reposter)
    <a
        class="relative flex items-center gap-1 mb-1 ml-12 pl-2 text-xs text-secondary hover:underline z-10"
        href="{{ route('profile.details', $reposter) }}"
        wire:navigate.hover
    >
        @svg('square_and_arrow_up_on_square_fill', 'fill-current', ['width' => '12'])

        <span>{{ $isSelfRepost ? __('You reposted') : __('Reposted by :user', ['user' => '@' . $reposter->slug]) }}</span>
    </a>
    @endif

    <div class="flex flex-row gap-2">
        @if ($isConnectedBelow)
            <div class="relative flex flex-col items-center w-12 shrink-0">
                <x-profile-image-view class="w-12 h-12 shrink-0" :user="$displayPost->user" />
                <div class="grow border-l border-primary -mb-2"></div>
            </div>
        @else
            <x-profile-image-view class="w-12 h-12" :user="$displayPost->user" />
        @endif

        <div class="flex flex-col w-full">
            <div class="flex gap-2 justify-between items-baseline w-full">
                <div class="flex flex-col grow min-w-0">
                    <div class="relative flex gap-1 min-w-0">
                        <a
                            class="inline-flex items-center font-semibold whitespace-nowrap overflow-hidden"
                            href="{{ route('profile.details', $displayPost->user) }}"
                            wire:navigate
                        >
                            {{ $displayPost->user->username }}
                        </a>

                        <x-user.badge-shelf :user="$displayPost->user" />
                    </div>

                    <div class="relative flex">
                        <a
                            class="inline-flex items-center text-sm text-secondary whitespace-nowrap overflow-hidden hover:underline"
                            href="{{ route('profile.details', $displayPost->user) }}"
                            wire:navigate.hover
                        >
                            {{ '@' . $displayPost->user->slug }}
                        </a>
                    </div>
                </div>

                @if ($showsFollowButton)
                    <x-tinted-pill-button
                        type="button"
                        class="relative shrink-0"
                        color="orange"
                        style="align-self: center; {{ $displayPost->user->isFollowed ? 'display: none;' : '' }}"
                        title="{{ __('Follow :x', ['x' => $displayPost->user->username]) }}"
                        x-show="!author.followed"
                        x-on:click="follow()"
                        x-bind:disabled="busy"
                    >{{ __('Follow') }}</x-tinted-pill-button>
                @endif

                <div class="flex items-center gap-2 text-sm text-secondary whitespace-nowrap">
                    @if ($isOnProfile)
                        <span
                            class="relative"
                            title="{{ __('Pinned') }}"
                            x-show="pinned"
                            @if (!$displayPost->is_pinned) style="display: none;" @endif
                        >
                            @svg('pin_fill', 'fill-current', ['width' => '12', 'aria-hidden' => 'true'])
                            <span class="sr-only">{{ __('Pinned') }}</span>
                        </span>
                    @endif

                    @if (!$canRepost)
                        <span class="relative" title="{{ __('Only followers can see this post') }}">
                            @svg('person_fill', 'fill-current', ['width' => '12', 'aria-hidden' => 'true'])
                            <span class="sr-only">{{ __('Only followers can see this post') }}</span>
                        </span>
                    @endif

                    <a class="relative hover:underline" title="{{ $displayPost->created_at }}"
                       href="{{ route('feed.details', $displayPost) }}" wire:navigate>{{ $displayPost->created_at->shortAbsoluteDiffForHumans() }}</a>
                </div>
            </div>

            <div class="isolate relative w-full max-w-prose pointer-events-none">
                @if ($contentWarning !== null)
                    <template x-ref="imageCover">
                        <x-feed.post-cover :warning="$contentWarning" />
                    </template>
                @endif

                <div @if ($contentWarning !== null) x-bind:data-named-cover="namesText" @endif>
                    <div
                        class="pointer-events-none"
                        style="white-space: pre-wrap; overflow-wrap: break-word;"
                        x-html="displayContent"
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

                @if ($hasLinkPreview)
                    <x-feed.post-attachment :warning="$contentWarning">
                        <div class="pointer-events-auto">
                            {!! $linkPreview->render() !!}
                        </div>
                    </x-feed.post-attachment>
                @endif

                @if ($room !== null)
                    <x-feed.post-attachment :warning="$contentWarning">
                        <x-feed.room-card class="mt-2 mb-2 pointer-events-auto" :room="$room" />
                    </x-feed.post-attachment>
                @endif

                @if ($displayPost->poll)
                    <x-feed.post-attachment :warning="$contentWarning">
                        <x-feed.poll class="mt-2 pointer-events-auto" :post="$displayPost" />
                    </x-feed.post-attachment>
                @endif

                @if ($displayPost->board)
                    <div class="flex flex-col items-start gap-2 mt-2 mb-2 pointer-events-auto">
                        <x-feed.post-attachment :warning="$contentWarning">
                            <x-feed.board class="w-full" :board="$displayPost->board" :credit="'@' . $displayPost->user->slug" />
                        </x-feed.post-attachment>

                        <x-tinted-pill-button type="button" color="orange" data-board-action x-on:click="makeBoard({{ Js::from($displayPost->board->forResource()) }}, {{ Js::from(route('feed.index')) }})">
                            @svg('rectangle_grid_3x2_fill', 'fill-current', ['width' => '14'])
                            {{ __('Make Yours') }}
                        </x-tinted-pill-button>
                    </div>
                @endif

                @if ($displayPost->recap)
                    <div class="flex flex-col items-start gap-2 mt-2 mb-2 pointer-events-auto">
                        <x-feed.post-attachment :warning="$contentWarning">
                            <x-feed.recap class="w-full" :recap="$displayPost->recap" :title="$displayPost->recap->deck($displayPost->user)->title()" :cards-url="route('feed.recap.cards', $displayPost, false)" />
                        </x-feed.post-attachment>

                        <x-tinted-pill-button :href="route('feed.recap', $displayPost)" color="orange" wire:navigate>{{ __('View Re:CAP') }}</x-tinted-pill-button>
                    </div>
                @endif

                @if ($card !== null)
                    <x-feed.post-attachment :warning="$contentWarning">
                        <x-share-card class="mt-2 mb-2 pointer-events-auto" :content="$card" :style="$displayPost->card['style']" :is-interactive="true" :is-posted="true" />
                    </x-feed.post-attachment>
                @endif

                @if ($quoteParent)
                    <x-feed.post-attachment :warning="$contentWarning">
                        <a class="relative flex flex-col mt-2 p-3 border border-primary rounded-lg bg-secondary hover:bg-tertiary pointer-events-auto"
                           href="{{ route('feed.details', $quoteParent) }}"
                           wire:navigate.hover>
                            <x-feed.quoted-post :post="$quoteParent" />
                        </a>
                    </x-feed.post-attachment>
                @elseif ($displayPost->is_repost && $displayPost->isParentDeleted())
                    <x-feed.deleted-post class="mt-2" />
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
                        <p class="ml-2 mr-2">{{ $displayPost->replies_count ?: '' }}</p>
                    </x-square-button>

                    <div class="relative">
                        <x-dropdown id="post-repost-{{ $displayPost->id }}" align="left" width="48" :overflow="false" contentClasses="bg-secondary p-1" :auto-placement="true">
                            <x-slot:trigger>
                                <x-square-button
                                    :class="$canRepost ? ($isReposted ? 'text-tint' : '') : 'opacity-50'"
                                    x-bind:class="{ 'text-tint': reposted }"
                                    x-bind:style="reposted ? { color: 'var(--tint-color)' } : {}"
                                    :title="$canRepost ? __('Repost') : __('You can’t repost a post for followers')"
                                    :disabled="!$canRepost"
                                >
                                    @svg('square_and_arrow_up_on_square_fill', 'fill-current', ['width' => '18'])

                                    <p class="ml-2 mr-2" x-text="reposts || ''">{{ $repostsCount ?: '' }}</p>
                                </x-square-button>
                            </x-slot:trigger>

                            <x-slot:content>
                                <x-feed.repost-items :post="$displayPost" :reposted="$isReposted" />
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
                    <x-dropdown id="post-menu-{{ $displayPost->id }}" align="right" width="48" :overflow="false" contentClasses="bg-secondary p-1" :auto-placement="true">
                        <x-slot:trigger>
                            <x-square-button
                                title="{{ __('More') }}"
                            >
                                @svg('ellipsis', 'fill-current', ['width' => '18'])
                            </x-square-button>
                        </x-slot:trigger>

                        <x-slot:content>
                            <x-feed.post-menu
                                :post="$displayPost"
                                :own="$canEdit"
                                :can-delete="$canDelete"
                                :can-reply="$canReply"
                                :can-repost="$canRepost"
                                :hearted="$isHearted"
                                :reposted="$isReposted"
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

@if ($isConnectedBelow)
    <div
        class="pt-2 pr-4 pb-2 pl-4"
        style="display: none;"
        x-data="{ deleted: false }"
        x-on:post-deleted.window="deleted = deleted || $event.detail.id === {{ Js::from($displayPost->id) }}"
        x-show="deleted"
    >
        <x-feed.deleted-post />
    </div>
@endif
