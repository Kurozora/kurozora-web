<?php

namespace App\Http\Resources;

use App\Enums\FeedVoteType;
use App\Models\FeedMessage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FeedMessageResourceBasic extends JsonResource
{
    /**
     * The resource instance.
     *
     * @var FeedMessage $resource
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
            'href' => route('api.feed.messages.details', $this->resource, false),
            'attributes' => [
                'body' => $this->resource->content,
                'content' => $this->resource->content,
                'contentHTML' => $this->resource->content_html ?? '',
                'contentMarkdown' => $this->resource->content_markdown ?? '',
                ...$this->resource->glyphAttributes(),
                'mentions' => $this->resource->mentionsForResource(),
                'poll' => $this->resource->poll?->resultsFor(auth()->user()),
                'metrics' => [
                    'heartCount' => $this->getHeartCount(),
                    'replyCount' => (int) $this->resource->replies_count,
                    'reShareCount' => (int) $this->resource->re_shares_count,
                    'bookmarkCount' => (int) $this->resource->bookmarks_count,
                    'viewCount' => (int) $this->resource->views_count,
                ],
                'isNSFW' => $this->resource->is_nsfw,
                'isPinned' => $this->resource->is_pinned,
                'isReply' => $this->resource->is_reply,
                'isReShare' => $this->resource->is_reshare,
                'isReShared' => (bool) $this->resource->isReShared,
                'isSpoiler' => $this->resource->is_spoiler,
                'audience' => $this->resource->audience()->value,
                'replyPermission' => $this->resource->reply_permission->value,
                'canReply' => $this->resource->canBeRepliedToBy(auth()->user()),
                'createdAt' => $this->resource->created_at->timestamp,
            ]
        ];

        // Add relationships
        $relationships = [];
        $relationships = array_merge($relationships, $this->getUserDetails());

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
        $myReshareID = $this->resource->my_reshare_id;

        return [
            'isHearted' => $user->getCurrentHeartValueFor($this->resource) == FeedVoteType::Heart,
            'isBookmarked' => (bool) $this->resource->isBookmarked,
            'isMuted' => $user->hasMutedConversation($this->resource),
            'myReShareID' => $myReshareID !== null ? (string) $myReshareID : null,
        ];
    }

    /**
     * Get the user details belonging to the feed message.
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
     * Returns the `Heart` reaction count.
     *
     * @return int
     */
    private function getHeartCount(): int
    {
        return (int) $this->resource->hearts_count;
    }
}
