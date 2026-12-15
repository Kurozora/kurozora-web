<?php

namespace App\Http\Controllers\API\v1;

use App\Helpers\JSONResult;
use App\Http\Controllers\Controller;
use App\Http\Requests\GetPaginatedRequest;
use App\Http\Requests\VoteOnChangeRequest;
use App\Http\Resources\ContributionResource;
use App\Models\ContributionChange;
use App\Models\ContributionReview;
use App\Services\CommunityReviewService;
use App\Support\ContributionFormatter;
use Illuminate\Http\JsonResponse;

class CommunityReviewController extends Controller
{
    /**
     * Returns the changes the signed-in user can still review, oldest first.
     *
     * @param GetPaginatedRequest $request
     *
     * @return JsonResponse
     */
    public function index(GetPaginatedRequest $request): JsonResponse
    {
        $data = $request->validated();
        $reviewerID = auth()->id();

        $changes = ContributionChange::awaitingReview()
            ->whereNotNull('model_id')
            ->whereRelation('contribution', 'user_id', '!=', $reviewerID)
            ->whereNotIn('id', ContributionReview::where('user_id', '=', $reviewerID)->select('contribution_change_id'))
            ->with('contribution.importRun')
            ->orderBy('id')
            ->cursorPaginate($data['limit'] ?? 25);

        $nextPageURL = str_replace($request->root(), '', $changes->nextPageUrl() ?? '');
        $formatter = ContributionFormatter::forChanges($changes->getCollection());

        return JSONResult::success([
            'data' => $changes->getCollection()
                ->map(fn (ContributionChange $change) => new ContributionResource((clone $change->contribution)->setRelation('fieldChanges', collect([$change]))->setRelation('user', null), $formatter))
                ->values(),
            'next' => empty($nextPageURL) ? null : $nextPageURL,
        ]);
    }

    /**
     * Records the signed-in user's vote on a change.
     *
     * @param VoteOnChangeRequest    $request
     * @param ContributionChange     $contributionChange
     * @param CommunityReviewService $communityReviewService
     *
     * @return JsonResponse
     */
    public function vote(VoteOnChangeRequest $request, ContributionChange $contributionChange, CommunityReviewService $communityReviewService): JsonResponse
    {
        $data = $request->validated();

        $communityReviewService->vote($contributionChange, auth()->user(), (int) $data['vote'], $data['note'] ?? null);

        return JSONResult::success();
    }
}
