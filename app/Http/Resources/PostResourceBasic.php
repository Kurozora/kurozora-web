<?php

namespace App\Http\Resources;

use App\Enums\FeedVoteType;
use App\Models\Post;
use App\Support\PostCard;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PostResourceBasic extends JsonResource
{
    /**
     * The resource instance.
     *
     * @var Post $resource
     */
    public $resource;

    /**
     * Transform the resource into an array.
     *
     * @param Request $request
     *
     * @return array
     */
    public function toArray(Request $request): array
    {
        $resource = [
            'id' => (string) $this->resource->id,
            'type' => 'feed-messages',
            'href' => route('api.feed.posts.details', $this->resource, false),
            'attributes' => [
                'body' => $this->resource->content,
                'content' => $this->resource->content,
                'contentHTML' => $this->resource->content_html ?? '',
                'contentMarkdown' => $this->resource->content_markdown ?? '',
                ...$this->resource->glyphAttributes(),
                'gifURL' => $this->resource->relationLoaded('linkPreview') ? $this->resource->linkPreview?->gifURL() : null,
                'mentions' => $this->resource->mentionsForResource(),
                'poll' => $this->resource->poll?->forResource(auth()->user()),
                'card' => PostCard::forResource($this->resource),
                'board' => $this->resource->board?->forResource(),
                'recap' => $this->resource->recap?->forResource($this->resource->user),
                'metrics' => [
                    'heartCount' => $this->getHeartCount(),
                    'replyCount' => (int) $this->resource->replies_count,
                    'repostCount' => (int) $this->resource->reposts_count,
                    // Read by app versions up to 1.16.0.
                    'reShareCount' => (int) $this->resource->reposts_count,
                    'bookmarkCount' => (int) $this->resource->bookmarks_count,
                    'viewCount' => (int) $this->resource->views_count,
                ],
                'isNSFW' => $this->resource->is_nsfw,
                'isPinned' => $this->resource->is_pinned,
                'isHighlighted' => $this->resource->highlighted_at !== null,
                'isReply' => $this->resource->is_reply,
                'isRepost' => $this->resource->is_repost,
                'isReposted' => (bool) $this->resource->isReposted,
                'isParentDeleted' => $this->resource->isParentDeleted(),
                // Read by app versions up to 1.16.0.
                'isReShare' => $this->resource->is_repost,
                'isReShared' => (bool) $this->resource->isReposted,
                'isSpoiler' => $this->resource->is_spoiler,
                'spoiler' => $this->resource->spoilerForResource(auth()->user()),
                'audience' => $this->resource->audience()->value,
                'replyPermission' => $this->resource->reply_permission->value,
                'canReply' => $this->resource->canBeRepliedToBy(auth()->user()),
                'createdAt' => $this->resource->created_at->timestamp,
            ]
        ];

        // Add relationships
        $relationships = [];
        $relationships = array_merge($relationships, $this->getUserDetails());

        if ($this->resource->relationLoaded('room') && $this->resource->room !== null) {
            $relationships = array_merge($relationships, $this->getRoomDetails());
        }

        if (auth()->check()) {
            $resource['attributes'] = array_merge($resource['attributes'], $this->getUserSpecificDetails());
        }

        return array_merge($resource, ['relationships' => $relationships]);
    }

    /**
     * Returns the user-specific details for the resource.
     *
     * @return array
     */
    protected function getUserSpecificDetails(): array
    {
        $user = auth()->user();
        $myRepostID = $this->resource->my_repost_id === null ? null : (string) $this->resource->my_repost_id;

        return [
            'isHearted' => $user->getCurrentHeartValueFor($this->resource) == FeedVoteType::Heart,
            'isBookmarked' => (bool) $this->resource->isBookmarked,
            'isMuted' => $user->hasMutedConversation($this->resource),
            'myRepostID' => $myRepostID,
            // Read by app versions up to 1.16.0.
            'myReShareID' => $myRepostID,
        ];
    }

    /**
     * Get the user details belonging to the post.
     *
     * @return array
     */
    private function getUserDetails(): array
    {
        return [
            'users' => [
                'data' => UserResource::collection([$this->resource->user]),
            ]
        ];
    }

    /**
     * Get the details of the room the post links to.
     *
     * @return array
     */
    private function getRoomDetails(): array
    {
        return [
            'rooms' => [
                'data' => RoomResource::collection([$this->resource->room]),
            ]
        ];
    }

    /**
     * Returns the `Heart` reaction count.
     *
     * @return int
     */
    private function getHeartCount(): int
    {
        return (int) $this->resource->hearts_count;
    }
}
