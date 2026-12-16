<?php

namespace App\Http\Controllers\API\v1;

use App\Helpers\JSONResult;
use App\Http\Controllers\Controller;
use App\Http\Requests\MergeEntryRequest;
use App\Http\Requests\TitleDeletionRequest;
use App\Http\Resources\ContributionResource;
use App\Models\Contribution;
use App\Models\TitleMerge;
use App\Support\EntryPresentation;
use App\Services\TitleMergeService;
use App\Support\ContributionFormatter;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

abstract class EntryMergeController extends Controller
{
    /**
     * Returns the merge waiting to apply to the entry.
     *
     * @param Model             $entry
     * @param TitleMergeService $titleMergeService
     *
     * @return JsonResponse
     */
    protected function showPendingMerge(Model $entry, TitleMergeService $titleMergeService): JsonResponse
    {
        $merge = $titleMergeService->pendingMerge($entry);

        return JSONResult::success([
            'data' => $merge === null ? [] : [$this->resource($merge)],
        ]);
    }

    /**
     * Returns what merging the entry into another would move, and what stops it.
     *
     * @param MergeEntryRequest $request
     * @param Model             $entry
     * @param TitleMergeService $titleMergeService
     *
     * @return JsonResponse
     */
    protected function planEntryMerge(MergeEntryRequest $request, Model $entry, TitleMergeService $titleMergeService): JsonResponse
    {
        $plan = $titleMergeService->plan($entry, $entry->newQueryWithoutScopes()->findOrFail($request->validated('keeper_id')));

        return JSONResult::success([
            'data' => [
                'blockers' => $plan['blockers'],
                'counts' => $plan['counts'],
                'lines' => TitleMergeService::planLines($plan, EntryPresentation::kind($entry)),
            ],
        ]);
    }

    /**
     * Schedules merging the entry into another, or merges it at once when the owner asks.
     *
     * @param MergeEntryRequest $request
     * @param Model             $entry
     * @param TitleMergeService $titleMergeService
     *
     * @return JsonResponse
     * @throws AuthorizationException
     */
    protected function mergeEntry(MergeEntryRequest $request, Model $entry, TitleMergeService $titleMergeService): JsonResponse
    {
        $data = $request->validated();
        $merge = $titleMergeService->scheduleMerge($entry, $entry->newQueryWithoutScopes()->findOrFail($data['keeper_id']), auth()->user(), trim($data['note']));

        return JSONResult::success([
            'data' => [$this->resource($merge)],
        ]);
    }

    /**
     * Withdraws the entry's waiting merge, or rejects it as the owner.
     *
     * @param Model             $entry
     * @param TitleMergeService $titleMergeService
     *
     * @return JsonResponse
     * @throws AuthorizationException
     */
    protected function cancelEntryMerge(Model $entry, TitleMergeService $titleMergeService): JsonResponse
    {
        $titleMergeService->cancelMerge($this->pendingMerge($entry, $titleMergeService), auth()->user());

        return JSONResult::success();
    }

    /**
     * Applies the entry's waiting merge as the owner.
     *
     * @param Model             $entry
     * @param TitleMergeService $titleMergeService
     *
     * @return JsonResponse
     * @throws AuthorizationException
     */
    protected function approveEntryMerge(Model $entry, TitleMergeService $titleMergeService): JsonResponse
    {
        $titleMergeService->approveMerge($this->pendingMerge($entry, $titleMergeService), auth()->user());

        return JSONResult::success();
    }

    /**
     * Puts the merged entry back with everything the merge moved.
     *
     * @param TitleDeletionRequest $request
     * @param Model                $entry
     * @param TitleMergeService    $titleMergeService
     *
     * @return JsonResponse
     * @throws AuthorizationException
     */
    protected function undoEntryMerge(TitleDeletionRequest $request, Model $entry, TitleMergeService $titleMergeService): JsonResponse
    {
        $merge = $titleMergeService->appliedMerge($entry)
            ?? throw new NotFoundHttpException(__('This wasn’t merged.'));

        $titleMergeService->undoMerge($merge, auth()->user(), trim($request->validated('note')));

        return JSONResult::success();
    }

    /**
     * The entry's waiting merge.
     *
     * @param Model             $entry
     * @param TitleMergeService $titleMergeService
     *
     * @return TitleMerge
     */
    private function pendingMerge(Model $entry, TitleMergeService $titleMergeService): TitleMerge
    {
        return $titleMergeService->pendingMerge($entry)
            ?? throw new NotFoundHttpException(__('This isn’t waiting to be merged.'));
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
