<?php

namespace App\Http\Resources;

use App\Models\FeedMessageDraft;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FeedMessageDraftResource extends JsonResource
{
    /**
     * The resource instance.
     *
     * @var FeedMessageDraft $resource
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
        $parentMessage = $this->resource->parentMessage;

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
                'isReShare' => $this->resource->is_reshare,
                'isSpoiler' => $this->resource->is_spoiler,
                'scheduledAt' => $this->resource->scheduled_at?->timestamp,
                'updatedAt' => $this->resource->updated_at->timestamp,
            ],
            'relationships' => $parentMessage === null ? (object) [] : [
                'parent' => [
                    'data' => FeedMessageResourceBasic::collection([$parentMessage]),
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
