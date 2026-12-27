<?php

namespace App\Support;

use App\Models\FeedMessage;
use App\Models\FeedMessageHashtag;
use App\Models\Mention;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;

final class RelatedFeedMessages
{
    /**
     * The number of messages listed.
     */
    private const int LIMIT = 5;

    /**
     * The number of messages considered.
     */
    private const int CANDIDATES = 25;

    /**
     * The messages to discover after reading the given one.
     *
     * @param FeedMessage $feedMessage
     * @param User|null   $viewer
     *
     * @return EloquentCollection
     */
    public static function get(FeedMessage $feedMessage, ?User $viewer): EloquentCollection
    {
        $positions = self::sharedTopicIDs($feedMessage)
            ->merge((new FeedRanking($viewer, true))->topIDs(self::CANDIDATES))
            ->unique()
            ->diff([$feedMessage->id, $feedMessage->parent_feed_message_id])
            ->values()
            ->flip();

        $visibleIDs = FeedMessage::noReplies()
            ->notMutedBy($viewer)
            ->visibleTo($viewer)
            ->whereKey($positions->keys())
            ->where('content', '!=', '')
            ->where(function (Builder $query) use ($feedMessage) {
                $query->whereNull('parent_feed_message_id')
                    ->orWhere('parent_feed_message_id', '!=', $feedMessage->id);
            })
            ->pluck('id')
            ->sortBy(fn (int $id) => $positions[$id])
            ->take(self::LIMIT);

        return FeedMessage::forResource($viewer)
            ->whereKey($visibleIDs)
            ->get()
            ->sortBy(fn (FeedMessage $related) => $positions[$related->id])
            ->values();
    }

    /**
     * The ids of the most popular messages with the same hashtags or titles.
     *
     * @param FeedMessage $feedMessage
     *
     * @return Collection
     */
    private static function sharedTopicIDs(FeedMessage $feedMessage): Collection
    {
        $hashtagIDs = $feedMessage->feedMessageHashtags()->pluck('hashtag_id');
        $mentions = $feedMessage->mentionModels()
            ->where('recipient_type', '!=', User::class)
            ->get(['recipient_type', 'recipient_id']);

        if ($hashtagIDs->isEmpty() && $mentions->isEmpty()) {
            return collect();
        }

        return FeedMessage::noReplies()
            ->where(function (Builder $query) use ($hashtagIDs, $mentions, $feedMessage) {
                $query->whereIn('id', FeedMessageHashtag::whereIn('hashtag_id', $hashtagIDs)->select('feed_message_id'));

                foreach ($mentions as $mention) {
                    $query->orWhereIn('id', Mention::where('model_type', '=', $feedMessage->getMorphClass())
                        ->where('recipient_type', '=', $mention->recipient_type)
                        ->where('recipient_id', '=', $mention->recipient_id)
                        ->select('model_id'));
                }
            })
            ->orderByDesc('ranking_score')
            ->orderByDesc('id')
            ->limit(self::CANDIDATES)
            ->pluck('id');
    }
}
