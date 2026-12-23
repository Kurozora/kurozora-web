<?php

namespace App\Traits;

use App\Enums\FeedVoteType;
use App\Enums\ReactionType;
use Illuminate\Database\Eloquent\Model;

trait HeartActionTrait {
    /**
     * Returns the user's current heart value for the given reactable.
     *
     * @param Model $reactable The object whose current reaction to get.
     * @return int the current user's heart value.
     */
    public function getCurrentHeartValueFor(Model $reactable): int
    {
        $hasHearted = $this->hasReactedTo($reactable, ReactionType::Heart());

        return $hasHearted ? FeedVoteType::Heart : FeedVoteType::UnHeart;
    }

    /**
     * Toggles the vote between 'Heart' and 'UnHeart'.
     *
     * @param Model $reactable The object to react on.
     * @return int the current state of the VoteType on the given Reactable object.
     */
    public function toggleHeart(Model $reactable): int
    {
        if ($this->hasReactedTo($reactable, ReactionType::Heart())) {
            $this->unreactTo($reactable, ReactionType::Heart());
            return 0;
        }

        $this->reactTo($reactable, ReactionType::Heart());
        return 1;
    }
}
