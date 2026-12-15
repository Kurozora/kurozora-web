<?php

namespace App\Services;

use App\Enums\ChangeStatus;
use App\Enums\ContributionRisk;
use App\Enums\ContributorTier;
use App\Enums\ReviewVote;
use App\Exceptions\ContributionConflictException;
use App\Models\ContributionChange;
use App\Models\ContributionReview;
use App\Models\ContributionReviewer;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

class CommunityReviewService
{
    /**
     * The weight a Contributor's vote starts with, in hundredths.
     *
     * @var int
     */
    const int CONTRIBUTOR_WEIGHT = 100;

    /**
     * The weight a Trusted contributor's vote starts with, in hundredths.
     *
     * @var int
     */
    const int TRUSTED_WEIGHT = 150;

    /**
     * The lowest weight a vote can carry, in hundredths.
     *
     * @var int
     */
    const int MINIMUM_WEIGHT = 20;

    /**
     * The highest weight a vote can carry, in hundredths.
     *
     * @var int
     */
    const int MAXIMUM_WEIGHT = 300;

    /**
     * How much a reviewer's weight rises when their vote matches the outcome, in hundredths.
     *
     * @var int
     */
    const int MATCH_REWARD = 10;

    /**
     * How much a reviewer's weight falls when their vote misses the outcome, in hundredths.
     *
     * @var int
     */
    const int MISS_PENALTY = 20;

    /**
     * The net weight in hundredths that settles a change of each risk.
     *
     * @var array
     */
    const array THRESHOLDS = [
        ContributionRisk::Low => 200,
        ContributionRisk::Medium => 300,
    ];

    /**
     * The days a reviewer first loses review rights for.
     *
     * @var int
     */
    const int SUSPENSION_DAYS = 30;

    /**
     * The number of votes anyone can cast in a minute.
     *
     * @var int
     */
    const int VOTES_PER_MINUTE = 30;

    /**
     * Whether the user may review other people's changes.
     *
     * @param User $user
     *
     * @return bool
     */
    public function canReview(User $user): bool
    {
        if ($user->can('edit-catalog') || !$user->canContribute() || $user->effectiveContributorTier()->value < ContributorTier::Contributor) {
            return false;
        }

        $suspendedUntil = ContributionReviewer::whereKey($user->id)->value('suspended_until');

        return $suspendedUntil === null || now()->greaterThanOrEqualTo($suspendedUntil);
    }

    /**
     * The weight of the user's vote, in hundredths.
     *
     * @param User $user
     *
     * @return int
     */
    public function weight(User $user): int
    {
        $score = (int) ContributionReviewer::whereKey($user->id)->value('score');

        return max(self::MINIMUM_WEIGHT, min(self::MAXIMUM_WEIGHT, $this->baseWeight($user) + $score));
    }

    /**
     * Record a vote on a change, and settle the change once enough votes agree.
     *
     * @param ContributionChange $change
     * @param User               $voter
     * @param int                $vote A `ReviewVote` value.
     * @param string|null        $note Why the change is rejected.
     *
     * @return void
     * @throws AuthorizationException
     * @throws ConflictHttpException
     * @throws TooManyRequestsHttpException
     * @throws ValidationException
     */
    public function vote(ContributionChange $change, User $voter, int $vote, ?string $note): void
    {
        if (!$this->canReview($voter)) {
            throw new AuthorizationException(__('You can’t review changes right now.'));
        }

        $rateLimitKey = 'community-votes:' . $voter->id;

        if (RateLimiter::tooManyAttempts($rateLimitKey, self::VOTES_PER_MINUTE)) {
            throw new TooManyRequestsHttpException(RateLimiter::availableIn($rateLimitKey), __('You’re reviewing too quickly. Try again in a minute.'));
        }

        RateLimiter::hit($rateLimitKey);

        if ($vote === ReviewVote::Reject && blank($note)) {
            throw ValidationException::withMessages([
                'note' => __('Say what’s wrong with the change, so its author can fix it.'),
            ]);
        }

        $change = DB::transaction(function () use ($change, $voter, $vote, $note) {
            $change = ContributionChange::with('contribution')
                ->lockForUpdate()
                ->findOrFail($change->id);

            if ($change->status->isNot(ChangeStatus::Pending) || $change->contribution->user_id === null || $change->contribution->import_run_id !== null) {
                throw new ConflictHttpException(__('This change was already reviewed or withdrawn.'));
            }

            if ($change->contribution->user_id === $voter->id) {
                throw new AuthorizationException(__('You can’t review your own changes.'));
            }

            // A suggested new entry is reviewed as a whole by staff.
            if ($change->model_id === null) {
                throw new ConflictHttpException(__('New entries are reviewed by staff.'));
            }

            if (ContributionReview::where('contribution_change_id', '=', $change->id)->where('user_id', '=', $voter->id)->exists()) {
                throw new ConflictHttpException(__('You already reviewed this change.'));
            }

            ContributionReview::create([
                'contribution_change_id' => $change->id,
                'user_id' => $voter->id,
                'vote' => $vote,
                'weight' => $this->weight($voter),
                'note' => $vote === ReviewVote::Reject ? trim((string) $note) : null,
            ]);

            return $change;
        });

        $this->settleIfAgreed($change, $voter);
    }

    /**
     * Move each reviewer's weight by whether their votes on the settled changes matched the outcome.
     *
     * @param int[] $changeIDs
     * @param int   $outcome A `ReviewVote` value.
     *
     * @return void
     */
    public function settleVotes(array $changeIDs, int $outcome): void
    {
        if (empty($changeIDs)) {
            return;
        }

        $reviewsByUser = ContributionReview::whereIn('contribution_change_id', $changeIDs)
            ->whereNotNull('user_id')
            ->with('user')
            ->get()
            ->groupBy('user_id');

        foreach ($reviewsByUser as $userID => $reviews) {
            $user = $reviews->first()->user;

            if ($user === null) {
                continue;
            }

            $delta = $reviews->sum(fn (ContributionReview $review) => $review->vote->is($outcome) ? self::MATCH_REWARD : -self::MISS_PENALTY);
            $reviewer = ContributionReviewer::firstOrCreate(['user_id' => $userID]);
            $baseWeight = $this->baseWeight($user);
            $score = min(self::MAXIMUM_WEIGHT - $baseWeight, $reviewer->score + $delta);

            if ($baseWeight + $score <= self::MINIMUM_WEIGHT) {
                $reviewer->forceFill([
                    'score' => 0,
                    'suspended_until' => now()->addDays(self::SUSPENSION_DAYS * 2 ** $reviewer->suspension_count),
                    'suspension_count' => $reviewer->suspension_count + 1,
                ])->save();
            } else {
                $reviewer->forceFill(['score' => $score])->save();
            }
        }
    }

    /**
     * The approving and rejecting votes on each change, with their net weight in hundredths.
     *
     * @param int[] $changeIDs
     *
     * @return array Keyed by change ID.
     */
    public function voteSummaries(array $changeIDs): array
    {
        if (empty($changeIDs)) {
            return [];
        }

        return ContributionReview::whereIn('contribution_change_id', $changeIDs)
            ->groupBy('contribution_change_id')
            ->selectRaw('contribution_change_id, SUM(vote = ?) AS approvals, SUM(vote = ?) AS rejections, SUM(CASE WHEN vote = ? THEN weight ELSE -weight END) AS net', [ReviewVote::Approve, ReviewVote::Reject, ReviewVote::Approve])
            ->toBase()
            ->get()
            ->mapWithKeys(fn (object $summary) => [(int) $summary->contribution_change_id => [
                'approvals' => (int) $summary->approvals,
                'rejections' => (int) $summary->rejections,
                'net' => (int) $summary->net,
            ]])
            ->all();
    }

    /**
     * Apply or reject the change once its votes pass the threshold for its risk.
     *
     * @param ContributionChange $change
     * @param User               $voter
     *
     * @return void
     */
    private function settleIfAgreed(ContributionChange $change, User $voter): void
    {
        $threshold = self::THRESHOLDS[$change->risk->value] ?? null;

        if ($threshold === null) {
            return;
        }

        $net = $this->voteSummaries([$change->id])[$change->id]['net'] ?? 0;
        $contributionService = app(ContributionService::class);

        try {
            if ($net >= $threshold) {
                $contributionService->approveChangesByCommunity(collect([$change]), $voter);
            } else if ($net <= -$threshold) {
                $contributionService->rejectChangesByCommunity(collect([$change]), $voter, $this->rejectionNote($change));
            }
        } catch (AuthorizationException|ConflictHttpException|ContributionConflictException|ValidationException) {
            // Staff decide changes whose field moved on or no longer passes its rules.
            return;
        }
    }

    /**
     * The reasons reviewers gave for rejecting the change.
     *
     * @param ContributionChange $change
     *
     * @return string
     */
    private function rejectionNote(ContributionChange $change): string
    {
        $reasons = ContributionReview::where('contribution_change_id', '=', $change->id)
            ->where('vote', '=', ReviewVote::Reject)
            ->whereNotNull('note')
            ->pluck('note')
            ->unique();

        return $reasons->isEmpty() ? __('Rejected in community review.') : $reasons->implode("\n");
    }

    /**
     * The weight the user's tier gives a vote, in hundredths.
     *
     * @param User $user
     *
     * @return int
     */
    private function baseWeight(User $user): int
    {
        return $user->effectiveContributorTier()->is(ContributorTier::Trusted) ? self::TRUSTED_WEIGHT : self::CONTRIBUTOR_WEIGHT;
    }
}
