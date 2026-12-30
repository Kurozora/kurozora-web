<?php

namespace App\Http\Resources;

use App\Enums\FeedVoteType;
use App\Models\Comment;
use App\Support\GlyphCatalog;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CommentResource extends JsonResource
{
    /**
     * The resource instance.
     *
     * @var Comment $resource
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
            'type' => 'comments',
            'attributes' => [
                'content' => $this->resource->content,
                'contentHTML' => $this->resource->content_html,
                'contentMarkdown' => $this->resource->content_markdown,
                'glyphs' => GlyphCatalog::attributesFor($this->resource->content),
                'position' => (int) $this->resource->position,
                'metrics' => [
                    'heartCount' => (int) $this->resource->likes_count,
                    'replyCount' => (int) $this->resource->replies_count,
                ],
                'isWellLiked' => $this->resource->isWellLiked,
                'isSpoiler' => $this->resource->is_spoiler,
                'isNSFW' => $this->resource->is_nsfw || $this->resource->is_nsfl,
                'isLocked' => $this->resource->is_locked,
                'createdAt' => $this->resource->created_at->timestamp,
            ],
            'relationships' => [
                'users' => [
                    'data' => UserResourceBasic::collection([$this->resource->user]),
                ],
            ],
        ];

        if (auth()->check()) {
            $resource['attributes']['isHearted'] = auth()->user()->getCurrentHeartValueFor($this->resource) == FeedVoteType::Heart;
        }

        return $resource;
    }
}
