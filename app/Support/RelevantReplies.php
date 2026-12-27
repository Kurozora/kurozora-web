<?php

namespace App\Support;

use App\Models\FeedMessage;
use App\Models\User;
use App\Models\UserFollow;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;

final class RelevantReplies extends RankedFeedMessages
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
     * The factor of replies the author of the message answered.
     */
    private const float ANSWERED_FACTOR = 3.0;

    /**
     * The factor of replies from people the viewer follows.
     */
    private const float FOLLOWED_FACTOR = 2.0;

    /**
     * The message whose replies are ranked.
     *
     * @var FeedMessage $feedMessage
     */
    private FeedMessage $feedMessage;

    /**
     * Create a new ranking.
     *
     * @param FeedMessage $feedMessage
     * @param User|null   $viewer
     * @param bool        $forResource
     */
    public function __construct(FeedMessage $feedMessage, ?User $viewer, bool $forResource = false)
    {
        parent::__construct($viewer, $forResource);

        $this->feedMessage = $feedMessage;
    }

    /**
     * The cache key of the ranked list.
     *
     * @return string
     */
    protected function cacheKey(): string
    {
        return 'feed:replies:' . $this->feedMessage->id;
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
        $authorID = (int) $this->feedMessage->user_id;
        $replies = $this->feedMessage->replies()
            ->where('created_at', '<=', date('Y-m-d H:i:s', $rankedAt))
            ->orderByDesc('id')
            ->limit(self::POOL_SIZE)
            ->toBase()
            ->get(['id', 'user_id', 'hearts_count', 'replies_count']);

        $answered = FeedMessage::repliesOnly()
            ->whereIn('parent_feed_message_id', $replies->where('replies_count', '>', 0)->pluck('id'))
            ->where('user_id', '=', $authorID)
            ->pluck('parent_feed_message_id')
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
            ? FeedMessage::forResource($this->viewer)
            : FeedMessage::forLockup($this->viewer);

        return $query->notMutedBy($this->viewer, false)
            ->whereKey($ids)
            ->get();
    }
}
