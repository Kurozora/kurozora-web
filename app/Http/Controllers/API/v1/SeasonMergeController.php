<?php

namespace App\Http\Controllers\API\v1;

use App\Http\Requests\MergeEntryRequest;
use App\Http\Requests\TitleDeletionRequest;
use App\Models\Season;
use App\Services\TitleMergeService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;

class SeasonMergeController extends EntryMergeController
{
    /**
     * Returns the merge waiting to apply to the season.
     *
     * @param Season            $season
     * @param TitleMergeService $titleMergeService
     *
     * @return JsonResponse
     */
    public function show(Season $season, TitleMergeService $titleMergeService): JsonResponse
    {
        return $this->showPendingMerge($season, $titleMergeService);
    }

    /**
     * Returns what merging the season into another would move, and what stops it.
     *
     * @param MergeEntryRequest $request
     * @param Season            $season
     * @param TitleMergeService $titleMergeService
     *
     * @return JsonResponse
     */
    public function plan(MergeEntryRequest $request, Season $season, TitleMergeService $titleMergeService): JsonResponse
    {
        return $this->planEntryMerge($request, $season, $titleMergeService);
    }

    /**
     * Schedules merging the season into another, or merges it at once when the owner asks.
     *
     * @param MergeEntryRequest $request
     * @param Season            $season
     * @param TitleMergeService $titleMergeService
     *
     * @return JsonResponse
     * @throws AuthorizationException
     */
    public function merge(MergeEntryRequest $request, Season $season, TitleMergeService $titleMergeService): JsonResponse
    {
        return $this->mergeEntry($request, $season, $titleMergeService);
    }

    /**
     * Withdraws the season's waiting merge, or rejects it as the owner.
     *
     * @param Season            $season
     * @param TitleMergeService $titleMergeService
     *
     * @return JsonResponse
     * @throws AuthorizationException
     */
    public function cancel(Season $season, TitleMergeService $titleMergeService): JsonResponse
    {
        return $this->cancelEntryMerge($season, $titleMergeService);
    }

    /**
     * Applies the season's waiting merge as the owner.
     *
     * @param Season            $season
     * @param TitleMergeService $titleMergeService
     *
     * @return JsonResponse
     * @throws AuthorizationException
     */
    public function approve(Season $season, TitleMergeService $titleMergeService): JsonResponse
    {
        return $this->approveEntryMerge($season, $titleMergeService);
    }

    /**
     * Puts the merged season back with everything the merge moved.
     *
     * @param TitleDeletionRequest $request
     * @param Season               $season
     * @param TitleMergeService    $titleMergeService
     *
     * @return JsonResponse
     * @throws AuthorizationException
     */
    public function undo(TitleDeletionRequest $request, Season $season, TitleMergeService $titleMergeService): JsonResponse
    {
        return $this->undoEntryMerge($request, $season, $titleMergeService);
    }
}
