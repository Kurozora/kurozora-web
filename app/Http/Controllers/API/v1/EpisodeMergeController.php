<?php

namespace App\Http\Controllers\API\v1;

use App\Http\Requests\MergeEntryRequest;
use App\Http\Requests\TitleDeletionRequest;
use App\Models\Episode;
use App\Services\TitleMergeService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;

class EpisodeMergeController extends EntryMergeController
{
    /**
     * Returns the merge waiting to apply to the episode.
     *
     * @param Episode           $episode
     * @param TitleMergeService $titleMergeService
     *
     * @return JsonResponse
     */
    public function show(Episode $episode, TitleMergeService $titleMergeService): JsonResponse
    {
        return $this->showPendingMerge($episode, $titleMergeService);
    }

    /**
     * Returns what merging the episode into another would move, and what stops it.
     *
     * @param MergeEntryRequest $request
     * @param Episode           $episode
     * @param TitleMergeService $titleMergeService
     *
     * @return JsonResponse
     */
    public function plan(MergeEntryRequest $request, Episode $episode, TitleMergeService $titleMergeService): JsonResponse
    {
        return $this->planEntryMerge($request, $episode, $titleMergeService);
    }

    /**
     * Schedules merging the episode into another, or merges it at once when the owner asks.
     *
     * @param MergeEntryRequest $request
     * @param Episode           $episode
     * @param TitleMergeService $titleMergeService
     *
     * @return JsonResponse
     * @throws AuthorizationException
     */
    public function merge(MergeEntryRequest $request, Episode $episode, TitleMergeService $titleMergeService): JsonResponse
    {
        return $this->mergeEntry($request, $episode, $titleMergeService);
    }

    /**
     * Withdraws the episode's waiting merge, or rejects it as the owner.
     *
     * @param Episode           $episode
     * @param TitleMergeService $titleMergeService
     *
     * @return JsonResponse
     * @throws AuthorizationException
     */
    public function cancel(Episode $episode, TitleMergeService $titleMergeService): JsonResponse
    {
        return $this->cancelEntryMerge($episode, $titleMergeService);
    }

    /**
     * Applies the episode's waiting merge as the owner.
     *
     * @param Episode           $episode
     * @param TitleMergeService $titleMergeService
     *
     * @return JsonResponse
     * @throws AuthorizationException
     */
    public function approve(Episode $episode, TitleMergeService $titleMergeService): JsonResponse
    {
        return $this->approveEntryMerge($episode, $titleMergeService);
    }

    /**
     * Puts the merged episode back with everything the merge moved.
     *
     * @param TitleDeletionRequest $request
     * @param Episode              $episode
     * @param TitleMergeService    $titleMergeService
     *
     * @return JsonResponse
     * @throws AuthorizationException
     */
    public function undo(TitleDeletionRequest $request, Episode $episode, TitleMergeService $titleMergeService): JsonResponse
    {
        return $this->undoEntryMerge($request, $episode, $titleMergeService);
    }
}
