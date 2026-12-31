<?php

namespace App\Http\Controllers\API\v1;

use App\Http\Requests\DeleteEntryRequest;
use App\Http\Requests\TitleDeletionRequest;
use App\Models\LiveAction;
use App\Services\ContributionService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;

class LiveActionDeletionController extends EntryDeletionController
{
    /**
     * Returns the live action's delete waiting for approval.
     *
     * @param LiveAction          $liveAction
     * @param ContributionService $contributionService
     *
     * @return JsonResponse
     * @throws AuthorizationException
     */
    public function show(LiveAction $liveAction, ContributionService $contributionService): JsonResponse
    {
        return $this->showPendingDelete($liveAction, $contributionService);
    }

    /**
     * Asks for the live action to be deleted.
     *
     * @param DeleteEntryRequest  $request
     * @param LiveAction          $liveAction
     * @param ContributionService $contributionService
     *
     * @return JsonResponse
     * @throws AuthorizationException
     */
    public function delete(DeleteEntryRequest $request, LiveAction $liveAction, ContributionService $contributionService): JsonResponse
    {
        return $this->deleteEntry($request, $liveAction, $contributionService);
    }

    /**
     * Cancels the live action's delete waiting for approval.
     *
     * @param LiveAction          $liveAction
     * @param ContributionService $contributionService
     *
     * @return JsonResponse
     * @throws AuthorizationException
     */
    public function cancel(LiveAction $liveAction, ContributionService $contributionService): JsonResponse
    {
        return $this->cancelEntryDelete($liveAction, $contributionService);
    }

    /**
     * Approves the live action's delete.
     *
     * @param LiveAction          $liveAction
     * @param ContributionService $contributionService
     *
     * @return JsonResponse
     * @throws AuthorizationException
     */
    public function approve(LiveAction $liveAction, ContributionService $contributionService): JsonResponse
    {
        return $this->approveEntryDelete($liveAction, $contributionService);
    }

    /**
     * Restores the deleted live action.
     *
     * @param TitleDeletionRequest $request
     * @param LiveAction           $liveAction
     * @param ContributionService  $contributionService
     *
     * @return JsonResponse
     * @throws AuthorizationException
     */
    public function restore(TitleDeletionRequest $request, LiveAction $liveAction, ContributionService $contributionService): JsonResponse
    {
        return $this->restoreEntry($request, $liveAction, $contributionService);
    }
}
