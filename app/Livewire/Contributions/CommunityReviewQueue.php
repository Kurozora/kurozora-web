<?php

namespace App\Livewire\Contributions;

use App\Enums\ReviewVote;
use App\Models\ContributionChange;
use App\Models\ContributionReview;
use App\Services\CommunityReviewService;
use App\Services\ContributionService;
use App\Support\ContributionFormatter;
use App\Support\ContributionSourceClassifier;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;
use Symfony\Component\HttpKernel\Exception\HttpException;

class CommunityReviewQueue extends Component
{
    use WithPagination;

    /**
     * The change being rejected.
     *
     * @var int|null $changeID
     */
    #[Locked]
    public ?int $changeID = null;

    /**
     * Whether the reviewer is writing why the change is rejected.
     *
     * @var bool $isRejecting
     */
    public bool $isRejecting = false;

    /**
     * Why the change is rejected, for its author.
     *
     * @var string $note
     */
    public string $note = '';

    /**
     * Vote to apply a change.
     *
     * @param CommunityReviewService $communityReviewService
     * @param int                    $changeID
     *
     * @return void
     */
    public function approve(CommunityReviewService $communityReviewService, int $changeID): void
    {
        $this->castVote($communityReviewService, $changeID, ReviewVote::Approve, null);
    }

    /**
     * Ask why a change is rejected.
     *
     * @param int $changeID
     *
     * @return void
     */
    public function startRejecting(int $changeID): void
    {
        $this->resetErrorBag();
        $this->changeID = $changeID;
        $this->note = '';
        $this->isRejecting = true;
    }

    /**
     * Vote to reject the change being rejected.
     *
     * @param CommunityReviewService $communityReviewService
     *
     * @return void
     */
    public function reject(CommunityReviewService $communityReviewService): void
    {
        if ($this->castVote($communityReviewService, $this->changeID, ReviewVote::Reject, $this->note)) {
            $this->isRejecting = false;
            $this->changeID = null;
            $this->note = '';
        }
    }

    /**
     * Record the signed-in reviewer's vote.
     *
     * @param CommunityReviewService $communityReviewService
     * @param int|null               $changeID
     * @param int                    $vote
     * @param string|null            $note
     *
     * @return bool Whether the vote was recorded.
     */
    private function castVote(CommunityReviewService $communityReviewService, ?int $changeID, int $vote, ?string $note): bool
    {
        $voter = auth()->user();
        abort_if($voter === null, 403);

        $this->resetErrorBag();

        try {
            $communityReviewService->vote(ContributionChange::findOrFail($changeID), $voter, $vote, $note);
        } catch (ValidationException $exception) {
            $this->addError('note', collect($exception->errors())->flatten()->first());
            return false;
        } catch (AuthorizationException|HttpException $exception) {
            $this->isRejecting = false;
            $this->addError('queue', $exception->getMessage());
            return false;
        }

        return true;
    }

    /**
     * Render the component.
     *
     * @return Application|Factory|View
     */
    public function render(): Application|Factory|View
    {
        $reviewerID = auth()->id();
        $changes = ContributionChange::awaitingReview()
            ->whereNotNull('model_id')
            ->whereRelation('contribution', 'user_id', '!=', $reviewerID)
            ->whereNotIn('id', ContributionReview::where('user_id', '=', $reviewerID)->select('contribution_change_id'))
            ->with('contribution')
            ->orderBy('id')
            ->paginate(25);
        $formatter = ContributionFormatter::forChanges($changes->getCollection());
        $contributionService = app(ContributionService::class);
        $domains = $changes->getCollection()
            ->map(fn (ContributionChange $change) => ContributionSourceClassifier::domain($change->contribution->source_url))
            ->filter()
            ->all();

        return view('livewire.contributions.community-review-queue', [
            'changes' => $changes,
            'formatter' => $formatter,
            'unreliableSources' => $contributionService->unreliableSources($domains),
        ]);
    }
}
