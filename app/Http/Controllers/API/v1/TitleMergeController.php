<?php

namespace App\Http\Controllers\API\v1;

use App\Helpers\JSONResult;
use App\Http\Controllers\Controller;
use App\Http\Requests\GetTitleMergePlanRequest;
use App\Http\Requests\MergeTitleRequest;
use App\Http\Requests\TitleDeletionRequest;
use App\Http\Resources\ContributionResource;
use App\Models\Anime;
use App\Models\Contribution;
use App\Models\TitleMerge;
use App\Services\TitleMergeService;
use App\Support\ContributionFormatter;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class TitleMergeController extends Controller
{
    /**
     * Returns the merge waiting to apply to the anime.
     *
     * @param Anime             $anime
     * @param TitleMergeService $titleMergeService
     *
     * @return JsonResponse
     */
    public function show(Anime $anime, TitleMergeService $titleMergeService): JsonResponse
    {
        $merge = $titleMergeService->pendingMerge($anime);

        return JSONResult::success([
            'data' => $merge === null ? [] : [$this->resource($merge)],
        ]);
    }

    /**
     * Returns what merging the anime into another would move, and what stops it.
     *
     * @param GetTitleMergePlanRequest $request
     * @param Anime                    $anime
     * @param TitleMergeService        $titleMergeService
     *
     * @return JsonResponse
     */
    public function plan(GetTitleMergePlanRequest $request, Anime $anime, TitleMergeService $titleMergeService): JsonResponse
    {
        $plan = $titleMergeService->plan($anime, Anime::withoutGlobalScopes()->findOrFail($request->validated('keeper_id')));

        return JSONResult::success([
            'data' => [
                'blockers' => $plan['blockers'],
                'counts' => $plan['counts'],
                'externalIDs' => array_keys($plan['externalIDs']),
                'lines' => TitleMergeService::planLines($plan, 'anime'),
            ],
        ]);
    }

    /**
     * Schedules merging the anime into another, or merges it at once when the owner asks.
     *
     * @param MergeTitleRequest $request
     * @param Anime             $anime
     * @param TitleMergeService $titleMergeService
     *
     * @return JsonResponse
     * @throws AuthorizationException
     */
    public function merge(MergeTitleRequest $request, Anime $anime, TitleMergeService $titleMergeService): JsonResponse
    {
        $data = $request->validated();
        $merge = $titleMergeService->scheduleMerge($anime, Anime::withoutGlobalScopes()->findOrFail($data['keeper_id']), auth()->user(), trim($data['note']));

        return JSONResult::success([
            'data' => [$this->resource($merge)],
        ]);
    }

    /**
     * Withdraws the anime's waiting merge, or rejects it as the owner.
     *
     * @param Anime             $anime
     * @param TitleMergeService $titleMergeService
     *
     * @return JsonResponse
     * @throws AuthorizationException
     */
    public function cancel(Anime $anime, TitleMergeService $titleMergeService): JsonResponse
    {
        $titleMergeService->cancelMerge($this->pendingMerge($anime, $titleMergeService), auth()->user());

        return JSONResult::success();
    }

    /**
     * Applies the anime's merge that waits for the owner.
     *
     * @param Anime             $anime
     * @param TitleMergeService $titleMergeService
     *
     * @return JsonResponse
     * @throws AuthorizationException
     */
    public function approve(Anime $anime, TitleMergeService $titleMergeService): JsonResponse
    {
        $titleMergeService->approveMerge($this->pendingMerge($anime, $titleMergeService), auth()->user());

        return JSONResult::success();
    }

    /**
     * Puts the merged anime back with everything the merge moved.
     *
     * @param TitleDeletionRequest $request
     * @param Anime                $anime
     * @param TitleMergeService    $titleMergeService
     *
     * @return JsonResponse
     * @throws AuthorizationException
     */
    public function undo(TitleDeletionRequest $request, Anime $anime, TitleMergeService $titleMergeService): JsonResponse
    {
        $merge = TitleMerge::where('model_type', '=', $anime->getMorphClass())
            ->where('duplicate_id', '=', $anime->id)
            ->whereNotNull('applied_at')
            ->whereNull('undone_at')
            ->latest('id')
            ->first()
            ?? throw new NotFoundHttpException(__('This title wasn’t merged.'));

        $titleMergeService->undoMerge($merge, auth()->user(), trim($request->validated('note')));

        return JSONResult::success();
    }

    /**
     * The anime's waiting merge.
     *
     * @param Anime             $anime
     * @param TitleMergeService $titleMergeService
     *
     * @return TitleMerge
     */
    private function pendingMerge(Anime $anime, TitleMergeService $titleMergeService): TitleMerge
    {
        return $titleMergeService->pendingMerge($anime)
            ?? throw new NotFoundHttpException(__('This title isn’t waiting to be merged.'));
    }

    /**
     * The merge's contribution as an API resource.
     *
     * @param TitleMerge $merge
     *
     * @return ContributionResource
     */
    private function resource(TitleMerge $merge): ContributionResource
    {
        $contribution = $merge->contribution->load([...Contribution::authorEagerLoads(), 'fieldChanges'])->setRelation('titleMerge', $merge);

        return new ContributionResource($contribution, new ContributionFormatter(collect([$contribution])));
    }
}
