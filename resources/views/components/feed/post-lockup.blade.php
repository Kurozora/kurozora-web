@props(['post', 'isDetailPage' => false, 'threadParentId' => null, 'isThreadParent' => false, 'isOnProfile' => false, 'isConnectedAbove' => false, 'isConnectedBelow' => false, 'hasLineAbove' => null])

@php
    $authUser = auth()->user();
    $isSimpleRepostEnvelope = $post->is_repost
        && trim((string) $post->content) === ''
        && $post->parentPost !== null;
    $displayPost = $isSimpleRepostEnvelope ? $post->parentPost : $post;

    $reposter = $isSimpleRepostEnvelope ? $post->user : null;
    $isSelfRepost = $reposter && $authUser && $reposter->id === $authUser->id;

    $isReplyInViewedThread = $threadParentId !== null && (int) $displayPost->parent_post_id === (int) $threadParentId;
    $replyParent = $displayPost->isReply() && !$isReplyInViewedThread && !$isThreadParent && !$isConnectedAbove ? $displayPost->parentPost : null;
    $isConnectedBelow = !$isDetailPage && ($isConnectedBelow || $isThreadParent);
    $hasLineAbove ??= $replyParent !== null || $isConnectedAbove;
    $isRepliedPostDeleted = $displayPost->is_reply && $displayPost->isParentDeleted() && !$isThreadParent;

    $articleClasses = 'relative flex flex-col pt-3 pr-4 pl-4 pb-1' . ($isConnectedBelow ? '' : ' border-b border-primary');
    $attributionClasses = 'relative flex items-center gap-2 mb-1 text-sm font-semibold text-secondary';

    $isHearted = $authUser && $authUser->getCurrentHeartValueFor($displayPost) == \App\Enums\FeedVoteType::Heart;
    $isReposted = (bool) $displayPost->isReposted;
    $isBookmarked = (bool) $displayPost->isBookmarked;
    $isMuted = $authUser?->hasMutedConversation($displayPost) ?? false;
    $isAuthorMuted = $authUser?->hasMuted($displayPost->user) ?? false;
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
        'hearts' => (int) $displayPost->hearts_count,
        'reposted' => $isReposted,
        'reposts' => (int) $displayPost->reposts_count,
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
        'bookmarks' => $isDetailPage ? (int) $displayPost->bookmarks_count : 0,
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
    @if ($isDetailPage) style="--row-inset: 1rem;" @endif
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
        <a class="{{ $attributionClasses }} hover:underline" href="{{ route('profile.details', $reposter) }}" wire:navigate.hover>
            <span class="flex justify-end w-12 shrink-0">
                @svg('arrow_2_squarepath', 'fill-current', ['width' => '16', 'aria-hidden' => 'true'])
            </span>

            <span>{{ $isSelfRepost ? __('You reposted') : __(':x reposted', ['x' => $reposter->username]) }}</span>
        </a>
    @endif

    @if ($isOnProfile)
        <p class="{{ $attributionClasses }}" x-show="pinned" @if (!$displayPost->is_pinned) style="display: none;" @endif>
            <span class="flex justify-end w-12 shrink-0">
                @svg('pin_fill', 'fill-current', ['width' => '14', 'aria-hidden' => 'true'])
            </span>

            <span>{{ __('Pinned') }}</span>
        </p>
    @endif

    <div class="flex flex-row gap-2 {{ $isDetailPage ? 'items-center' : '' }}">
        <div class="relative flex flex-col items-center w-12 shrink-0">
            @if ($hasLineAbove)
                <span class="absolute" style="top: -0.75rem; width: 2px; height: 0.5rem; background-color: var(--border-color);" aria-hidden="true"></span>
            @endif

            <x-profile-image-view class="w-12 h-12 shrink-0" :user="$displayPost->user" />

            @if ($isConnectedBelow)
                <span class="grow mt-1" style="width: 2px; margin-bottom: -0.25rem; background-color: var(--border-color);" aria-hidden="true"></span>
            @endif
        </div>

        <div class="flex flex-col w-full min-w-0">
            <div class="flex items-center gap-2 w-full">
                <div class="flex grow min-w-0 {{ $isDetailPage ? 'flex-col' : 'items-center' }}">
                    <div class="flex items-center min-w-0">
                        <a class="relative min-w-0 font-bold whitespace-nowrap overflow-hidden text-ellipsis hover:underline" href="{{ route('profile.details', $displayPost->user) }}" wire:navigate>{{ $displayPost->user->username }}</a>

                        <div class="min-w-0" style="flex-shrink: 10;">
                            <x-user.badge-shelf :user="$displayPost->user" />
                        </div>

                        @if ($isDetailPage && !$canRepost)
                            <x-feed.followers-only />
                        @endif
                    </div>

                    <a class="relative min-w-0 text-secondary whitespace-nowrap overflow-hidden text-ellipsis hover:underline" style="flex-shrink: 1000;" href="{{ route('profile.details', $displayPost->user) }}" wire:navigate.hover>{{ '@' . $displayPost->user->slug }}</a>

                    @unless ($isDetailPage)
                        <a class="relative shrink-0 ml-1 text-secondary whitespace-nowrap hover:underline" title="{{ $displayPost->created_at }}" href="{{ route('feed.details', $displayPost) }}" wire:navigate>· {{ $displayPost->shortAge() }}</a>

                        @if (!$canRepost)
                            <x-feed.followers-only class="ml-1" />
                        @endif
                    @endunless
                </div>

                @if ($showsFollowButton)
                    <x-tinted-pill-button
                        type="button"
                        class="relative shrink-0"
                        color="orange"
                        :style="$displayPost->user->isFollowed ? 'display: none;' : ''"
                        title="{{ __('Follow :x', ['x' => $displayPost->user->username]) }}"
                        x-show="!author.followed"
                        x-on:click="follow()"
                        x-bind:disabled="busy"
                    >{{ __('Follow') }}</x-tinted-pill-button>
                @endif

                {{-- More Options --}}
                <div class="shrink-0" style="margin: -0.25rem -0.5rem -0.25rem 0;">
                    <x-dropdown id="post-menu-{{ $displayPost->id }}" align="right" width="48" :overflow="false" contentClasses="bg-secondary p-1" :auto-placement="true">
                        <x-slot:trigger>
                            <x-square-button title="{{ __('More') }}">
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

            @unless ($isDetailPage)
                <x-feed.post-body :post="$displayPost" :$contentWarning :$card :$room :$hasLinkPreview />
                <x-feed.post-actions :post="$displayPost" :$canReply :$canRepost :$isHearted :$isReposted :$isBookmarked />
            @endunless
        </div>
    </div>

    @if ($isDetailPage)
        <x-feed.post-body class="mt-2" :post="$displayPost" :$contentWarning :$card :$room :$hasLinkPreview :$isDetailPage />
        <x-feed.post-details class="mt-3" :post="$displayPost" />
        <x-feed.post-actions class="mt-1" :post="$displayPost" :$canReply :$canRepost :$isHearted :$isReposted :$isBookmarked :$isDetailPage />
        <x-feed.replies-bar :post="$displayPost" />
    @endif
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
