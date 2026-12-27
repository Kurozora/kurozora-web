<?php

namespace App\Http\Resources;

use App\Models\PostDraft;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PostDraftResource extends JsonResource
{
    /**
     * The resource instance.
     *
     * @var PostDraft $resource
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
        $parentPost = $this->resource->parentPost;

        return [
            'id' => (string) $this->resource->id,
            'type' => 'feed-message-drafts',
            'href' => route('api.feed.drafts.update', $this->resource, false),
            'attributes' => [
                'content' => $this->resource->content ?? '',
                'mentions' => array_map(fn (array $mention) => [
                    'type' => $mention['type'],
                    'id' => (string) $mention['id'],
                ], $this->resource->mentions ?? []),
                'poll' => $this->poll(),
                'audience' => $this->resource->audience->value,
                'replyPermission' => $this->resource->reply_permission->value,
                'isNSFW' => $this->resource->is_nsfw,
                'isReply' => $this->resource->is_reply,
                'isReShare' => $this->resource->is_repost,
                'isSpoiler' => $this->resource->is_spoiler,
                'scheduledAt' => $this->resource->scheduled_at?->timestamp,
                'updatedAt' => $this->resource->updated_at->timestamp,
            ],
            'relationships' => $parentPost === null ? (object) [] : [
                'parent' => [
                    'data' => PostResourceBasic::collection([$parentPost]),
                ],
            ],
        ];
    }

    /**
     * Returns the poll of the draft.
     *
     * @return array|null
     */
    private function poll(): ?array
    {
        if ($this->resource->poll === null) {
            return null;
        }

        return [
            'options' => array_map(strval(...), array_values($this->resource->poll['options'] ?? [])),
            'duration' => (int) $this->resource->poll['duration'],
        ];
    }
}
