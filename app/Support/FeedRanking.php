<?php

namespace App\Support;

use App\Enums\ReactionType;
use App\Models\FeedMessage;
use App\Models\Reaction;
use App\Models\User;
use App\Models\UserBlock;
use App\Models\UserFollow;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

final class FeedRanking extends RankedFeedMessages
{
    /**
     * The number of recent messages that are ranked.
     */
    private const int POOL_SIZE = 500;

    /**
     * The value of a person's heart.
     */
    private const float HEART_WEIGHT = 1.0;

    /**
     * The value of a person's re-share.
     */
    private const float RE_SHARE_WEIGHT = 2.0;

    /**
     * The value of a person's reply.
     */
    private const float REPLY_WEIGHT = 3.0;

    /**
     * The value of a person's quote.
     */
    private const float QUOTE_WEIGHT = 4.0;

    /**
     * The number of new messages after which a message is worth half as much.
     */
    private const int HALF_LIFE_MESSAGES = 10;

    /**
     * The shortest time after which a message is worth half as much.
     */
    private const float MINIMUM_HALF_LIFE_HOURS = 8.0;

    /**
     * The longest time after which a message is worth half as much.
     */
    private const float MAXIMUM_HALF_LIFE_HOURS = 168.0;

    /**
     * The factor of messages from people the viewer doesn't follow.
     */
    private const float OUT_OF_NETWORK_FACTOR = 0.75;

    /**
     * The decay of an author's repeated messages.
     */
    private const float AUTHOR_DIVERSITY_DECAY = 0.5;

    /**
     * The lowest factor of an author's repeated messages.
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
     * The factor of messages the viewer already engaged with.
     */
    private const float ENGAGED_FACTOR = 0.5;

    /**
     * The factor of messages from new authors.
     */
    private const float NEW_AUTHOR_FACTOR = 1.5;

    /**
     * The most messages a new author has.
     */
    private const int NEW_AUTHOR_MESSAGES = 3;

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
     * The ids of the messages ranked highest this minute.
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
     * Adds the replies of followed people to the messages of people the viewer doesn't follow.
     *
     * @param Collection $feedMessages
     * @param array      $ranking
     *
     * @return void
     */
    protected function attachReplies(Collection $feedMessages, array $ranking): void
    {
        $replyIDs = array_intersect_key($ranking['replies'] ?? [], array_flip($feedMessages->pluck('id')->all()));

        if (!$this->forResource || $replyIDs === []) {
            return;
        }

        $replies = FeedMessage::forResource($this->viewer, 0)
            ->notMutedBy($this->viewer, false)
            ->whereKey($replyIDs)
            ->get()
            ->groupBy('parent_feed_message_id');

        foreach ($feedMessages as $feedMessage) {
            if ($replies->has($feedMessage->id)) {
                $feedMessage->setRelation('threadMessages', $replies[$feedMessage->id]);
            }
        }
    }

    /**
     * The ranked and older message ids at the given position.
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

        $older = FeedMessage::noReplies()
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
     * Orders the recent messages by the viewer's likely interest.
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
                ->unique(fn (array $signal) => $signal['is_plain_re_share'] ? $signal['parent_id'] : $signal['id'])
                ->pluck('id')
                ->all(),
            'oldest' => $signals->count() === self::POOL_SIZE ? $signals->min('id') : null,
        ];
    }

    /**
     * The latest reply of a followed person to each message of someone the viewer doesn't follow.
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
            ->filter(fn (array $signal) => !$signal['is_plain_re_share'] && !$this->isInNetwork($signal['user_id'], $viewer))
            ->pluck('id');

        return FeedMessage::repliesOnly()
            ->whereIn('parent_feed_message_id', $parentIDs)
            ->whereIn('user_id', array_keys($viewer['following']))
            ->where('created_at', '<=', date('Y-m-d H:i:s', $rankedAt))
            ->orderBy('id')
            ->toBase()
            ->get(['id', 'user_id', 'parent_feed_message_id', 'created_at'])
            ->keyBy('parent_feed_message_id')
            ->map(fn (object $reply) => [
                'id' => (int) $reply->id,
                'user_id' => (int) $reply->user_id,
                'created_at' => strtotime($reply->created_at),
            ])
            ->all();
    }

    /**
     * The hours after which a message is worth half as much at the current posting pace.
     *
     * @param Collection $signals
     * @param int        $rankedAt
     *
     * @return float
     */
    private function halfLife(Collection $signals, int $rankedAt): float
    {
        $reference = $signals->get(self::HALF_LIFE_MESSAGES - 1) ?? $signals->last();
        $hours = $reference === null ? 0 : ($rankedAt - $reference['created_at']) / 3600;

        return clamp($hours, self::MINIMUM_HALF_LIFE_HOURS, self::MAXIMUM_HALF_LIFE_HOURS);
    }

    /**
     * Whether the message can appear in the viewer's feed.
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

        // Plain re-shares and posts for followers only come from people the viewer follows.
        $needsFollow = $signal['is_plain_re_share'] || ($signal['is_for_followers'] ?? false);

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
     * The logarithm of the message's value to the viewer.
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
     * Orders the messages so one author doesn't fill the feed.
     *
     * @param Collection $scored
     *
     * @return Collection
     */
    private function diversified(Collection $scored): Collection
    {
        $order = [['score', 'desc'], ['id', 'desc']];
        $messageCounts = [];

        return $scored->sortBy($order)
            ->map(function (array $signal) use (&$messageCounts) {
                $earlier = $messageCounts[$signal['user_id']] ?? 0;
                $messageCounts[$signal['user_id']] = $earlier + 1;
                $decay = self::AUTHOR_DIVERSITY_DECAY ** $earlier;
                $signal['score'] += log((1 - self::AUTHOR_DIVERSITY_FLOOR) * $decay + self::AUTHOR_DIVERSITY_FLOOR);

                return $signal;
            })
            ->sortBy($order)
            ->values();
    }

    /**
     * The signals of the recent messages every viewer shares.
     *
     * @return array
     */
    private function signals(): array
    {
        $feedMessages = FeedMessage::noReplies()
            ->orderByDesc('id')
            ->limit(self::POOL_SIZE)
            ->toBase()
            ->select(['id', 'user_id', 'parent_feed_message_id', 'audience_user_id', 'hearts_count', 'created_at'])
            ->selectRaw("is_reshare = 1 AND content = '' as is_plain_re_share")
            ->get();

        // Authors don't raise their own messages.
        $engagement = FeedMessage::from(FeedMessage::TABLE_NAME, 'child')
            ->join(FeedMessage::TABLE_NAME . ' as parent', 'parent.id', '=', 'child.parent_feed_message_id')
            ->whereIn('parent.id', $feedMessages->pluck('id'))
            ->whereColumn('child.user_id', '!=', 'parent.user_id')
            ->groupBy('parent.id')
            ->toBase()
            ->selectRaw('parent.id as id')
            ->selectRaw('COUNT(DISTINCT CASE WHEN child.is_reply = 1 THEN child.user_id END) as repliers')
            ->selectRaw("COUNT(DISTINCT CASE WHEN child.is_reshare = 1 AND child.content = '' THEN child.user_id END) as re_sharers")
            ->selectRaw("COUNT(DISTINCT CASE WHEN child.is_reshare = 1 AND child.content != '' THEN child.user_id END) as quoters")
            ->get()
            ->keyBy('id');

        $messageCounts = FeedMessage::noReplies()
            ->whereIn('user_id', $feedMessages->pluck('user_id')->unique())
            ->groupBy('user_id')
            ->toBase()
            ->selectRaw('user_id, COUNT(*) as message_count')
            ->pluck('message_count', 'user_id');

        return $feedMessages
            ->map(fn (object $feedMessage) => [
                'id' => (int) $feedMessage->id,
                'user_id' => (int) $feedMessage->user_id,
                'parent_id' => (int) $feedMessage->parent_feed_message_id,
                'is_for_followers' => $feedMessage->audience_user_id !== null,
                'is_plain_re_share' => (bool) $feedMessage->is_plain_re_share,
                'is_new_author' => $messageCounts[$feedMessage->user_id] <= self::NEW_AUTHOR_MESSAGES,
                'created_at' => strtotime($feedMessage->created_at),
                'engagement' => array_sum([
                    self::HEART_WEIGHT * $feedMessage->hearts_count,
                    self::REPLY_WEIGHT * ($engagement[$feedMessage->id]->repliers ?? 0),
                    self::RE_SHARE_WEIGHT * ($engagement[$feedMessage->id]->re_sharers ?? 0),
                    self::QUOTE_WEIGHT * ($engagement[$feedMessage->id]->quoters ?? 0),
                ]),
            ])
            ->all();
    }

    /**
     * The people and messages the viewer interacts with.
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
            ->join(FeedMessage::TABLE_NAME . ' as message', 'message.id', '=', $reactions . '.reactable_id')
            ->where($reactions . '.user_id', '=', $viewerID)
            ->where('reactable_type', '=', (new FeedMessage())->getMorphClass())
            ->where('reaction_type', '=', ReactionType::Heart)
            ->where($reactions . '.created_at', '>=', $since)
            ->toBase()
            ->get(['message.id as id', 'message.user_id as author_id']);

        $answered = FeedMessage::from(FeedMessage::TABLE_NAME, 'child')
            ->join(FeedMessage::TABLE_NAME . ' as message', 'message.id', '=', 'child.parent_feed_message_id')
            ->where('child.user_id', '=', $viewerID)
            ->where('child.created_at', '>=', $since)
            ->toBase()
            ->get(['message.id as id', 'message.user_id as author_id']);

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
