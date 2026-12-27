<?php

namespace App\Support;

use App\Models\Post;
use App\Models\User;
use App\Models\UserFollow;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;

final class RelevantReplies extends RankedPosts
{
    /**
     * The number of recent replies that are ranked.
     */
    private const int POOL_SIZE = 1000;

    /**
     * The value of a person's reply compared to a heart.
     */
    private const float REPLY_WEIGHT = 3.0;

    /**
     * The factor of replies the author of the post answered.
     */
    private const float ANSWERED_FACTOR = 3.0;

    /**
     * The factor of replies from people the viewer follows.
     */
    private const float FOLLOWED_FACTOR = 2.0;

    /**
     * The post whose replies are ranked.
     *
     * @var Post $post
     */
    private Post $post;

    /**
     * Create a new ranking.
     *
     * @param Post      $post
     * @param User|null $viewer
     * @param bool      $forResource
     */
    public function __construct(Post $post, ?User $viewer, bool $forResource = false)
    {
        parent::__construct($viewer, $forResource);

        $this->post = $post;
    }

    /**
     * The cache key of the ranked list.
     *
     * @return string
     */
    protected function cacheKey(): string
    {
        return 'feed:replies:' . $this->post->id;
    }

    /**
     * Orders the replies by the viewer's likely interest.
     *
     * @param int $rankedAt
     *
     * @return array
     */
    protected function rank(int $rankedAt): array
    {
        $authorID = (int) $this->post->user_id;
        $replies = $this->post->replies()
            ->where('created_at', '<=', date('Y-m-d H:i:s', $rankedAt))
            ->orderByDesc('id')
            ->limit(self::POOL_SIZE)
            ->toBase()
            ->get(['id', 'user_id', 'hearts_count', 'replies_count']);

        $answered = Post::repliesOnly()
            ->whereIn('parent_post_id', $replies->where('replies_count', '>', 0)->pluck('id'))
            ->where('user_id', '=', $authorID)
            ->pluck('parent_post_id')
            ->flip();
        $following = $this->viewer === null ? collect() : UserFollow::where('user_id', '=', $this->viewer->id)
            ->where('followable_type', '=', $this->viewer->getMorphClass())
            ->whereIn('followable_id', $replies->pluck('user_id')->unique())
            ->pluck('followable_id')
            ->flip();

        return [
            'ids' => $replies
                ->map(fn (object $reply) => [
                    'id' => (int) $reply->id,
                    'score' => array_product([
                        1 + log(1 + $reply->hearts_count + self::REPLY_WEIGHT * $reply->replies_count),
                        $answered->has($reply->id) || (int) $reply->user_id === $authorID ? self::ANSWERED_FACTOR : 1,
                        $following->has($reply->user_id) ? self::FOLLOWED_FACTOR : 1,
                    ]),
                ])
                ->sortBy([['score', 'desc'], ['id', 'desc']])
                ->pluck('id')
                ->all(),
        ];
    }

    /**
     * The replies with everything their lockup shows.
     *
     * @param int[] $ids
     *
     * @return EloquentCollection
     */
    protected function load(array $ids): EloquentCollection
    {
        if ($ids === []) {
            return new EloquentCollection();
        }

        $query = $this->forResource
            ? Post::forResource($this->viewer)
            : Post::forLockup($this->viewer);

        return $query->notMutedBy($this->viewer, false)
            ->whereKey($ids)
            ->get();
    }
}
