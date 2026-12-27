<?php

namespace App\Http\Resources;

use App\Models\Post;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PostResource extends JsonResource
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
     * @return array
     */
    public function toArray(Request $request): array
    {
        // Get basic response
        $resource = PostResourceBasic::make($this->resource)->toArray($request);

        // Add relationships
        $relationships = $resource['relationships'];

        if ($this->resource->parentPost !== null && ($this->resource->is_repost || $this->resource->is_reply)) {
            $relationships = array_merge($relationships, $this->getParentPost());
        }

        if ($this->resource->relationLoaded('threadPosts')) {
            $relationships = array_merge($relationships, $this->getThreadPosts());
        }

        return array_merge($resource, ['relationships' => $relationships]);
    }

    /**
     * Get the parent post to which the current post belongs.
     *
     * @return array
     */
    private function getParentPost(): array
    {
        $parentPost = $this->resource->parentPost;
        $isNestedQuote = $parentPost->is_repost && $parentPost->relationLoaded('parentPost');

        return [
            'parent' => [
                'data' => $isNestedQuote
                    ? PostResource::collection([$parentPost])
                    : PostResourceBasic::collection([$parentPost])
            ]
        ];
    }

    /**
     * Get the replies shown in a thread with the post.
     *
     * @return array
     */
    private function getThreadPosts(): array
    {
        return [
            'messages' => [
                'data' => PostResourceBasic::collection($this->resource->threadPosts)
            ]
        ];
    }

    /**
     * Get the reposts belonging to the post.
     *
     * @return array
     */
    private function getReposts(): array
    {
        return [
            'messages' => [
                'data' => PostResourceBasic::collection(
                   $this->resource->reposts()
                       ->orderByDesc('created_at')
                       ->paginate(25)
                )
            ]
        ];
    }

    /**
     * Get the replies belonging to the post.
     *
     * @return array
     */
    private function getReplies(): array
    {
        return [
            'messages' => [
                'data' => PostResource::collection(
                    $this->resource->replies()
                        ->orderByDesc('created_at')
                        ->paginate(25))
            ]
        ];
    }
}
