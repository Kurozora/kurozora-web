<?php

namespace App\Support;

use App\Models\FeedMessage;
use App\Models\User;
use Illuminate\Support\Collection;

final class ReplyThreads
{
    /**
     * The most replies shown under a reply.
     */
    private const int MAXIMUM_LENGTH = 10;

    /**
     * Adds the exchange between the author and each reply's author to the replies.
     *
     * @param Collection $replies
     * @param int        $authorID
     * @param User|null  $viewer
     *
     * @return void
     */
    public static function attach(Collection $replies, int $authorID, ?User $viewer): void
    {
        $threads = self::threads($replies, $authorID);

        if ($threads === []) {
            return;
        }

        $feedMessages = FeedMessage::forResource($viewer, 0)
            ->notMutedBy($viewer, false)
            ->visibleTo($viewer)
            ->whereKey(array_merge(...$threads))
            ->get()
            ->keyBy('id');

        foreach ($replies as $reply) {
            // A hidden message ends the exchange.
            $thread = collect($threads[$reply->id] ?? [])
                ->takeWhile(fn (int $id) => $feedMessages->has($id))
                ->map(fn (int $id) => $feedMessages[$id]);

            if ($thread->isNotEmpty()) {
                $reply->setRelation('threadMessages', $thread->values());
            }
        }
    }

    /**
     * The message ids of the exchange under each reply.
     *
     * @param Collection $replies
     * @param int        $authorID
     *
     * @return array
     */
    private static function threads(Collection $replies, int $authorID): array
    {
        $authors = $replies->pluck('user_id', 'id')->all();
        $lastIDs = $replies->where('replies_count', '>', 0)->pluck('id', 'id')->all();
        $threads = [];

        for ($length = 0; $length < self::MAXIMUM_LENGTH && $lastIDs !== []; $length++) {
            $answers = FeedMessage::repliesOnly()
                ->whereIn('parent_feed_message_id', $lastIDs)
                ->whereIn('user_id', array_unique([$authorID, ...array_values(array_intersect_key($authors, $lastIDs))]))
                ->orderBy('id')
                ->toBase()
                ->get(['id', 'user_id', 'parent_feed_message_id'])
                ->groupBy('parent_feed_message_id');

            foreach ($lastIDs as $replyID => $lastID) {
                // The author has to answer first.
                $participants = $length === 0 ? [$authorID] : [$authorID, (int) $authors[$replyID]];
                $answer = $answers->get($lastID)?->first(fn (object $answer) => in_array((int) $answer->user_id, $participants, true));

                if ($answer === null) {
                    unset($lastIDs[$replyID]);
                    continue;
                }

                $threads[$replyID][] = (int) $answer->id;
                $lastIDs[$replyID] = (int) $answer->id;
            }
        }

        return $threads;
    }
}
