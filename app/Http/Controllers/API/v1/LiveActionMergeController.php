<?php

namespace App\Http\Controllers\API\v1;

use App\Http\Requests\MergeEntryRequest;
use App\Http\Requests\TitleDeletionRequest;
use App\Models\LiveAction;
use App\Services\TitleMergeService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;

class LiveActionMergeController extends EntryMergeController
{
    /**
     * Returns the live action's merge waiting for approval.
     *
     * @param LiveAction        $liveAction
     * @param TitleMergeService $titleMergeService
     *
     * @return JsonResponse
     * @throws AuthorizationException
     */
    public function show(LiveAction $liveAction, TitleMergeService $titleMergeService): JsonResponse
    {
        return $this->showPendingMerge($liveAction, $titleMergeService);
    }

    /**
     * Returns what merging the live action changes.
     *
     * @param MergeEntryRequest $request
     * @param LiveAction        $liveAction
     * @param TitleMergeService $titleMergeService
     *
     * @return JsonResponse
     * @throws AuthorizationException
     */
    public function plan(MergeEntryRequest $request, LiveAction $liveAction, TitleMergeService $titleMergeService): JsonResponse
    {
        return $this->planEntryMerge($request, $liveAction, $titleMergeService);
    }

    /**
     * Asks for the live action to be merged.
     *
     * @param MergeEntryRequest $request
     * @param LiveAction        $liveAction
     * @param TitleMergeService $titleMergeService
     *
     * @return JsonResponse
     * @throws AuthorizationException
     */
    public function merge(MergeEntryRequest $request, LiveAction $liveAction, TitleMergeService $titleMergeService): JsonResponse
    {
        return $this->mergeEntry($request, $liveAction, $titleMergeService);
    }

    /**
     * Cancels the live action's merge waiting for approval.
     *
     * @param LiveAction        $liveAction
     * @param TitleMergeService $titleMergeService
     *
     * @return JsonResponse
     * @throws AuthorizationException
     */
    public function cancel(LiveAction $liveAction, TitleMergeService $titleMergeService): JsonResponse
    {
        return $this->cancelEntryMerge($liveAction, $titleMergeService);
    }

    /**
     * Approves the live action's merge.
     *
     * @param LiveAction        $liveAction
     * @param TitleMergeService $titleMergeService
     *
     * @return JsonResponse
     * @throws AuthorizationException
     */
    public function approve(LiveAction $liveAction, TitleMergeService $titleMergeService): JsonResponse
    {
        return $this->approveEntryMerge($liveAction, $titleMergeService);
    }

    /**
     * Undoes the live action's merge.
     *
     * @param TitleDeletionRequest $request
     * @param LiveAction           $liveAction
     * @param TitleMergeService    $titleMergeService
     *
     * @return JsonResponse
     * @throws AuthorizationException
     */
    public function undo(TitleDeletionRequest $request, LiveAction $liveAction, TitleMergeService $titleMergeService): JsonResponse
    {
        return $this->undoEntryMerge($request, $liveAction, $titleMergeService);
    }
}
