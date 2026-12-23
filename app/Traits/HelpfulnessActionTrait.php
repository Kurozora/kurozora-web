<?php

namespace App\Traits;

use App\Enums\ParentalGuideReaction;
use App\Enums\ReactionType;
use Illuminate\Database\Eloquent\Model;

trait HelpfulnessActionTrait
{
    // Weight boundary
    const float MAX_HELPFULNESS_WEIGHT = 5.0;

    /**
     * Toggle the user's helpful reaction on the given reactable.
     *
     * @param Model                      $reactable The reactable to react on.
     * @param ParentalGuideReaction|null $reaction  The reaction to apply.
     *
     * @return ParentalGuideReaction|null The reaction now in effect.
     */
    public function setHelpfulness(Model $reactable, ?ParentalGuideReaction $reaction): ?ParentalGuideReaction
    {
        $hasHelpful = $this->hasReactedTo($reactable, ReactionType::Helpful());
        $hasUnhelpful = $this->hasReactedTo($reactable, ReactionType::Unhelpful());

        if ($reaction === null) {
            if ($hasHelpful) {
                $this->unreactTo($reactable, ReactionType::Helpful());
            }

            if ($hasUnhelpful) {
                $this->unreactTo($reactable, ReactionType::Unhelpful());
            }

            return null;
        }

        $rate = $this->helpfulnessVoteWeight();

        if ($reaction->is(ParentalGuideReaction::Helpful)) {
            if ($hasUnhelpful) {
                $this->unreactTo($reactable, ReactionType::Unhelpful());
            }

            if (!$hasHelpful) {
                $this->reactTo($reactable, ReactionType::Helpful(), $rate);
            }
        } else {
            if ($hasHelpful) {
                $this->unreactTo($reactable, ReactionType::Helpful());
            }

            if (!$hasUnhelpful) {
                $this->reactTo($reactable, ReactionType::Unhelpful(), $rate);
            }
        }

        return $reaction;
    }

    /**
     * The weight the user's vote carries.
     *
     * @return float
     */
    public function helpfulnessVoteWeight(): float
    {
        return self::helpfulnessWeightFor((int) $this->reputation_count);
    }

    /**
     * The vote weight earned by the given reputation.
     *
     * @param int $reputationCount
     *
     * @return float
     */
    public static function helpfulnessWeightFor(int $reputationCount): float
    {
        return min(self::MAX_HELPFULNESS_WEIGHT, 1.0 + log(1 + max(0, $reputationCount), 2) / 2);
    }

    /**
     * Returns the user's current helpful or unhelpful reaction on the reactable.
     *
     * @param Model $reactable The reactable to inspect.
     *
     * @return ParentalGuideReaction|null
     */
    public function getHelpfulnessFor(Model $reactable): ?ParentalGuideReaction
    {
        if ($this->hasReactedTo($reactable, ReactionType::Helpful())) {
            return ParentalGuideReaction::Helpful();
        }

        if ($this->hasReactedTo($reactable, ReactionType::Unhelpful())) {
            return ParentalGuideReaction::Unhelpful();
        }

        return null;
    }
}
