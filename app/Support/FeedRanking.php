<?php

namespace App\Support;

use App\Enums\ReactionType;
use App\Models\Post;
use App\Models\Reaction;
use App\Models\User;
use App\Models\UserBlock;
use App\Models\UserFollow;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

final class FeedRanking extends RankedPosts
{
    /**
     * The number of recent posts that are ranked.
     */
    private const int POOL_SIZE = 500;

    /**
     * The value of a person's heart.
     */
    private const float HEART_WEIGHT = 1.0;

    /**
     * The value of a person's repost.
     */
    private const float REPOST_WEIGHT = 2.0;

    /**
     * The value of a person's reply.
     */
    private const float REPLY_WEIGHT = 3.0;

    /**
     * The value of a person's quote.
     */
    private const float QUOTE_WEIGHT = 4.0;

    /**
     * The number of new posts after which a post is worth half as much.
     */
    private const int HALF_LIFE_POSTS = 10;

    /**
     * The shortest time after which a post is worth half as much.
     */
    private const float MINIMUM_HALF_LIFE_HOURS = 8.0;

    /**
     * The longest time after which a post is worth half as much.
     */
    private const float MAXIMUM_HALF_LIFE_HOURS = 168.0;

    /**
     * The factor of posts from people the viewer doesn't follow.
     */
    private const float OUT_OF_NETWORK_FACTOR = 0.75;

    /**
     * The decay of an author's repeated posts.
     */
    private const float AUTHOR_DIVERSITY_DECAY = 0.5;

    /**
     * The lowest factor of an author's repeated posts.
     */
    private const float AUTHOR_DIVERSITY_FLOOR = 0.25;

    /**
     * The interactions with an author after which more don't count.
     */
    private const int MAXIMUM_INTERACTIONS = 10;

    /**
     * The days of the viewer's activity that shape the ranking.
     */
    private const int INTERACTION_WINDOW_DAYS = 180;

    /**
     * The factor of posts the viewer already engaged with.
     */
    private const float ENGAGED_FACTOR = 0.5;

    /**
     * The factor of posts from new authors.
     */
    private const float NEW_AUTHOR_FACTOR = 1.5;

    /**
     * The most posts a new author has.
     */
    private const int NEW_AUTHOR_POSTS = 3;

    /**
     * The cache key of the signals every viewer shares.
     */
    private const string SIGNALS_CACHE_KEY = 'feed:ranking:signals';

    /**
     * Forgets the signals every viewer shares.
     *
     * @return void
     */
    public static function flush(): void
    {
        Cache::forget(self::SIGNALS_CACHE_KEY);
    }

    /**
     * The cache key of the ranked list.
     *
     * @return string
     */
    protected function cacheKey(): string
    {
        return 'feed:ranking';
    }

    /**
     * The ids of the posts ranked highest this minute.
     *
     * @param int $limit
     *
     * @return int[]
     */
    public function topIDs(int $limit): array
    {
        $rankedAt = now()->startOfMinute()->timestamp;

        return array_slice($this->ranking($rankedAt)['ids'], 0, $limit);
    }

    /**
     * Adds the threads to the posts, or the replies of followed people to those of others.
     *
     * @param Collection $posts
     * @param array      $ranking
     *
     * @return void
     */
    protected function attachReplies(Collection $posts, array $ranking): void
    {
        PostThreads::attach($posts, $this->viewer, $this->forResource);

        $posts = $posts->reject(fn (Post $post) => $post->relationLoaded('threadPosts'));
        $replyIDs = array_intersect_key($ranking['replies'] ?? [], array_flip($posts->pluck('id')->all()));

        if (!$this->forResource || $replyIDs === []) {
            return;
        }

        $replies = Post::forResource($this->viewer, 0)
            ->notMutedBy($this->viewer, false)
            ->whereKey($replyIDs)
            ->get()
            ->groupBy('parent_post_id');

        foreach ($posts as $post) {
            if ($replies->has($post->id)) {
                $post->setRelation('threadPosts', $replies[$post->id]);
            }
        }
    }

    /**
     * The ranked and older post ids at the given position.
     *
     * @param array $ranking
     * @param int   $position
     * @param int   $limit
     *
     * @return int[]
     */
    protected function idsAt(array $ranking, int $position, int $limit): array
    {
        $ids = parent::idsAt($ranking, $position, $limit);

        if (count($ids) === $limit || $ranking['oldest'] === null) {
            return $ids;
        }

        $older = Post::noReplies()
            ->visibleTo($this->viewer)
            ->where('id', '<', $ranking['oldest'])
            ->orderByDesc('id')
            ->offset(max(0, $position - count($ranking['ids'])))
            ->limit($limit - count($ids))
            ->pluck('id')
            ->all();

        return [...$ids, ...$older];
    }

    /**
     * Orders the recent posts by the viewer's likely interest.
     *
     * @param int $rankedAt
     *
     * @return array
     */
    protected function rank(int $rankedAt): array
    {
        $signals = collect(Cache::remember(self::SIGNALS_CACHE_KEY, now()->addMinute(), fn () => $this->signals()));
        $viewer = $this->viewerSignals();
        $halfLife = $this->halfLife($signals, $rankedAt);
        $replies = $this->followedReplies($signals, $viewer, $rankedAt);

        $scored = $signals
            ->filter(fn (array $signal) => $signal['created_at'] <= $rankedAt && $this->isEligible($signal, $viewer))
            ->map(fn (array $signal) => $signal + ['reply' => $replies[$signal['id']] ?? null])
            ->map(fn (array $signal) => $signal + ['score' => $this->score($signal, $viewer, $rankedAt, $halfLife)]);

        return [
            'replies' => array_map(fn (array $reply) => $reply['id'], $replies),
            'ids' => $this->diversified($scored)
                ->unique(fn (array $signal) => $signal['is_plain_repost'] ? $signal['parent_id'] : $signal['id'])
                ->pluck('id')
                ->all(),
            'oldest' => $signals->count() === self::POOL_SIZE ? $signals->min('id') : null,
        ];
    }

    /**
     * The latest reply of a followed person to each post of someone the viewer doesn't follow.
     *
     * @param Collection $signals
     * @param array      $viewer
     * @param int        $rankedAt
     *
     * @return array
     */
    private function followedReplies(Collection $signals, array $viewer, int $rankedAt): array
    {
        if ($viewer['following'] === []) {
            return [];
        }

        $parentIDs = $signals
            ->filter(fn (array $signal) => !$signal['is_plain_repost'] && !$this->isInNetwork($signal['user_id'], $viewer))
            ->pluck('id');

        return Post::repliesOnly()
            ->whereIn('parent_post_id', $parentIDs)
            ->whereIn('user_id', array_keys($viewer['following']))
            ->where('created_at', '<=', date('Y-m-d H:i:s', $rankedAt))
            ->orderBy('id')
            ->toBase()
            ->get(['id', 'user_id', 'parent_post_id', 'created_at'])
            ->keyBy('parent_post_id')
            ->map(fn (object $reply) => [
                'id' => (int) $reply->id,
                'user_id' => (int) $reply->user_id,
                'created_at' => strtotime($reply->created_at),
            ])
            ->all();
    }

    /**
     * The hours after which a post is worth half as much at the current posting pace.
     *
     * @param Collection $signals
     * @param int        $rankedAt
     *
     * @return float
     */
    private function halfLife(Collection $signals, int $rankedAt): float
    {
        $reference = $signals->get(self::HALF_LIFE_POSTS - 1) ?? $signals->last();
        $hours = $reference === null ? 0 : ($rankedAt - $reference['created_at']) / 3600;

        return clamp($hours, self::MINIMUM_HALF_LIFE_HOURS, self::MAXIMUM_HALF_LIFE_HOURS);
    }

    /**
     * Whether the post can appear in the viewer's feed.
     *
     * @param array $signal
     * @param array $viewer
     *
     * @return bool
     */
    private function isEligible(array $signal, array $viewer): bool
    {
        if (isset($viewer['blocked'][$signal['user_id']])) {
            return false;
        }

        // Plain reposts and posts for followers only come from people the viewer follows.
        $needsFollow = $signal['is_plain_repost'] || ($signal['is_for_followers'] ?? false);

        return !$needsFollow || $this->isInNetwork($signal['user_id'], $viewer);
    }

    /**
     * Whether the viewer follows or is the author.
     *
     * @param int   $authorID
     * @param array $viewer
     *
     * @return bool
     */
    private function isInNetwork(int $authorID, array $viewer): bool
    {
        return $authorID === $this->viewer?->id || isset($viewer['following'][$authorID]);
    }

    /**
     * The logarithm of the post's value to the viewer.
     *
     * @param array $signal
     * @param array $viewer
     * @param int   $rankedAt
     * @param float $halfLife
     *
     * @return float
     */
    private function score(array $signal, array $viewer, int $rankedAt, float $halfLife): float
    {
        $reply = $signal['reply'];
        $interactions = min($viewer['interactions'][$reply['user_id'] ?? $signal['user_id']] ?? 0, self::MAXIMUM_INTERACTIONS);
        $ageInHours = ($rankedAt - ($reply['created_at'] ?? $signal['created_at'])) / 3600;

        $value = array_product([
            1 + log(1 + $signal['engagement']),
            1 + $interactions / self::MAXIMUM_INTERACTIONS,
            $reply !== null || $this->isInNetwork($signal['user_id'], $viewer) ? 1 : self::OUT_OF_NETWORK_FACTOR,
            $signal['is_new_author'] ? self::NEW_AUTHOR_FACTOR : 1,
            isset($viewer['engaged'][$signal['id']]) ? self::ENGAGED_FACTOR : 1,
        ]);

        return log($value) - M_LN2 * $ageInHours / $halfLife;
    }

    /**
     * Orders the posts so one author doesn't fill the feed.
     *
     * @param Collection $scored
     *
     * @return Collection
     */
    private function diversified(Collection $scored): Collection
    {
        $order = [['score', 'desc'], ['id', 'desc']];
        $postCounts = [];

        return $scored->sortBy($order)
            ->map(function (array $signal) use (&$postCounts) {
                $earlier = $postCounts[$signal['user_id']] ?? 0;
                $postCounts[$signal['user_id']] = $earlier + 1;
                $decay = self::AUTHOR_DIVERSITY_DECAY ** $earlier;
                $signal['score'] += log((1 - self::AUTHOR_DIVERSITY_FLOOR) * $decay + self::AUTHOR_DIVERSITY_FLOOR);

                return $signal;
            })
            ->sortBy($order)
            ->values();
    }

    /**
     * The signals of the recent posts every viewer shares.
     *
     * @return array
     */
    private function signals(): array
    {
        $posts = Post::noReplies()
            ->orderByDesc('id')
            ->limit(self::POOL_SIZE)
            ->toBase()
            ->select(['id', 'user_id', 'parent_post_id', 'audience_user_id', 'hearts_count', 'created_at'])
            ->selectRaw("is_repost = 1 AND content = '' as is_plain_repost")
            ->get();

        // Authors don't raise their own posts.
        $engagement = Post::from(Post::TABLE_NAME, 'child')
            ->join(Post::TABLE_NAME . ' as parent', 'parent.id', '=', 'child.parent_post_id')
            ->whereIn('parent.id', $posts->pluck('id'))
            ->whereColumn('child.user_id', '!=', 'parent.user_id')
            ->groupBy('parent.id')
            ->toBase()
            ->selectRaw('parent.id as id')
            ->selectRaw('COUNT(DISTINCT CASE WHEN child.is_reply = 1 THEN child.user_id END) as repliers')
            ->selectRaw("COUNT(DISTINCT CASE WHEN child.is_repost = 1 AND child.content = '' THEN child.user_id END) as reposters")
            ->selectRaw("COUNT(DISTINCT CASE WHEN child.is_repost = 1 AND child.content != '' THEN child.user_id END) as quoters")
            ->get()
            ->keyBy('id');

        $postCounts = Post::noReplies()
            ->whereIn('user_id', $posts->pluck('user_id')->unique())
            ->groupBy('user_id')
            ->toBase()
            ->selectRaw('user_id, COUNT(*) as post_count')
            ->pluck('post_count', 'user_id');

        return $posts
            ->map(fn (object $post) => [
                'id' => (int) $post->id,
                'user_id' => (int) $post->user_id,
                'parent_id' => (int) $post->parent_post_id,
                'is_for_followers' => $post->audience_user_id !== null,
                'is_plain_repost' => (bool) $post->is_plain_repost,
                'is_new_author' => $postCounts[$post->user_id] <= self::NEW_AUTHOR_POSTS,
                'created_at' => strtotime($post->created_at),
                'engagement' => array_sum([
                    self::HEART_WEIGHT * $post->hearts_count,
                    self::REPLY_WEIGHT * ($engagement[$post->id]->repliers ?? 0),
                    self::REPOST_WEIGHT * ($engagement[$post->id]->reposters ?? 0),
                    self::QUOTE_WEIGHT * ($engagement[$post->id]->quoters ?? 0),
                ]),
            ])
            ->all();
    }

    /**
     * The people and posts the viewer interacts with.
     *
     * @return array
     */
    private function viewerSignals(): array
    {
        if ($this->viewer === null) {
            return ['following' => [], 'blocked' => [], 'interactions' => [], 'engaged' => []];
        }

        $viewerID = $this->viewer->id;
        $since = now()->subDays(self::INTERACTION_WINDOW_DAYS);
        $reactions = Reaction::TABLE_NAME;

        $hearted = Reaction::query()
            ->join(Post::TABLE_NAME . ' as post', 'post.id', '=', $reactions . '.reactable_id')
            ->where($reactions . '.user_id', '=', $viewerID)
            ->where('reactable_type', '=', (new Post())->getMorphClass())
            ->where('reaction_type', '=', ReactionType::Heart)
            ->where($reactions . '.created_at', '>=', $since)
            ->toBase()
            ->get(['post.id as id', 'post.user_id as author_id']);

        $answered = Post::from(Post::TABLE_NAME, 'child')
            ->join(Post::TABLE_NAME . ' as post', 'post.id', '=', 'child.parent_post_id')
            ->where('child.user_id', '=', $viewerID)
            ->where('child.created_at', '>=', $since)
            ->toBase()
            ->get(['post.id as id', 'post.user_id as author_id']);

        $engaged = $hearted->concat($answered);

        $blocked = UserBlock::where('user_id', '=', $viewerID)
            ->orWhere('blocked_user_id', '=', $viewerID)
            ->toBase()
            ->get(['user_id', 'blocked_user_id'])
            ->map(fn (object $block) => (int) $block->user_id === $viewerID ? $block->blocked_user_id : $block->user_id);

        return [
            'following' => UserFollow::where('user_id', '=', $viewerID)
                ->where('followable_type', '=', $this->viewer->getMorphClass())
                ->pluck('followable_id')
                ->flip()
                ->all(),
            'blocked' => $blocked->flip()->all(),
            'interactions' => $engaged->where('author_id', '!=', $viewerID)->countBy('author_id')->all(),
            'engaged' => $engaged->pluck('id')->flip()->all(),
        ];
    }
}
