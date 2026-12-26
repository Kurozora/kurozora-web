<?php

namespace App\Observers;

use App\Enums\ReactionType;
use App\Jobs\UpdateLikeNotification;
use App\Models\FeedMessage;
use App\Models\Reaction;

class ReactionObserver
{
    /**
     * Handle the Reaction "created" event.
     *
     * @param Reaction $reaction
     *
     * @return void
     */
    public function created(Reaction $reaction): void
    {
        $this->bump($reaction, 1);
        $this->updateLikeNotification($reaction);
    }

    /**
     * Handle the Reaction "deleted" event.
     *
     * @param Reaction $reaction
     *
     * @return void
     */
    public function deleted(Reaction $reaction): void
    {
        $this->bump($reaction, -1);
        $this->updateLikeNotification($reaction);
    }

    /**
     * Brings the message author's like notification up to date.
     *
     * @param Reaction $reaction
     *
     * @return void
     */
    private function updateLikeNotification(Reaction $reaction): void
    {
        if ($reaction->reactable_type !== FeedMessage::class || !$reaction->reaction_type->is(ReactionType::Heart)) {
            return;
        }

        UpdateLikeNotification::dispatch((int) $reaction->user_id, (int) $reaction->reactable_id)
            ->afterCommit();
    }

    /**
     * Applies the reaction's effect to its reactable's denormalized counters.
     *
     * @param Reaction $reaction
     * @param int      $delta
     *
     * @return void
     */
    private function bump(Reaction $reaction, int $delta): void
    {
        $reactableClass = $reaction->reactable_type;
        $column = $reactableClass::reactionCountColumns()[$reaction->reaction_type->value] ?? null;
        $totalColumn = $reactableClass::totalReactionCountColumn();

        foreach (array_filter([$column, $totalColumn]) as $counterColumn) {
            $query = $reactableClass::query()->whereKey($reaction->reactable_id);

            if ($delta > 0) {
                $query->increment($counterColumn);
            } else {
                $query->where($counterColumn, '>', 0)->decrement($counterColumn);
            }
        }
    }
}
