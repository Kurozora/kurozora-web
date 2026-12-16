<?php

namespace App\Http\Controllers\API\v1;

use App\Enums\ContributorTier;
use App\Helpers\JSONResult;
use App\Http\Controllers\Controller;
use App\Http\Requests\GetPaginatedRequest;
use App\Http\Resources\ContributionResource;
use App\Models\Contribution;
use App\Models\ContributionChange;
use App\Services\ContributionService;
use App\Support\ContributionFormatter;
use Illuminate\Http\JsonResponse;

class MeContributionController extends Controller
{
    /**
     * Returns the signed-in user's contributions with the status of each change, newest first.
     *
     * @param GetPaginatedRequest $request
     *
     * @return JsonResponse
     */
    public function index(GetPaginatedRequest $request): JsonResponse
    {
        $data = $request->validated();

        $contributions = Contribution::where('user_id', '=', auth()->id())
            ->whereNull('import_run_id')
            ->with([...Contribution::authorEagerLoads(), 'importRun', 'fieldChanges'])
            ->orderByDesc('id')
            ->cursorPaginate($data['limit'] ?? 25);

        foreach ($contributions as $contribution) {
            $contribution->fieldChanges->each->setRelation('contribution', $contribution);
        }

        $nextPageURL = str_replace($request->root(), '', $contributions->nextPageUrl() ?? '');
        $formatter = ContributionFormatter::forChanges($contributions->getCollection()->flatMap->fieldChanges->values());

        return JSONResult::success([
            'data' => $contributions->getCollection()
                ->map(fn (Contribution $contribution) => new ContributionResource($contribution, $formatter))
                ->values(),
            'next' => empty($nextPageURL) ? null : $nextPageURL,
        ]);
    }

    /**
     * Takes back one of the signed-in user's changes waiting for review.
     *
     * @param ContributionChange  $contributionChange
     * @param ContributionService $contributionService
     *
     * @return JsonResponse
     */
    public function withdraw(ContributionChange $contributionChange, ContributionService $contributionService): JsonResponse
    {
        $contributionService->withdrawChange($contributionChange, auth()->user());

        return JSONResult::success();
    }

    /**
     * Returns where the signed-in user stands in the contributor tiers.
     *
     * @param ContributionService $contributionService
     *
     * @return JsonResponse
     */
    public function progress(ContributionService $contributionService): JsonResponse
    {
        $progress = $contributionService->contributorProgress(auth()->user());

        return JSONResult::success([
            'data' => [
                'tier' => $progress['tier']->value,
                'acceptedCount' => $progress['accepted'],
                'nextStep' => $progress['nextStep'],
                'progress' => $progress['progress'],
                'tiers' => array_map(fn (int $tier) => [
                    'tier' => $tier,
                    'name' => ContributorTier::fromValue($tier)->description,
                    'summary' => ContributorTier::fromValue($tier)->summary(),
                    'requirement' => ContributorTier::fromValue($tier)->requirement(),
                ], ContributorTier::getValues()),
                'guideURL' => route('kb.contributing'),
            ],
        ]);
    }
}
