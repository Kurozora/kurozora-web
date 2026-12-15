<?php

namespace App\Http\Controllers\API\v1;

use App\Http\Requests\DeleteEntryRequest;
use App\Http\Requests\TitleDeletionRequest;
use App\Models\Season;
use App\Services\ContributionService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;

class SeasonDeletionController extends EntryDeletionController
{
    /**
     * Returns the delete waiting to apply to the season.
     *
     * @param Season              $season
     * @param ContributionService $contributionService
     *
     * @return JsonResponse
     */
    public function show(Season $season, ContributionService $contributionService): JsonResponse
    {
        return $this->showPendingDelete($season, $contributionService);
    }

    /**
     * Schedules the season's delete, or deletes it at once when the owner asks.
     *
     * @param DeleteEntryRequest  $request
     * @param Season              $season
     * @param ContributionService $contributionService
     *
     * @return JsonResponse
     * @throws AuthorizationException
     */
    public function delete(DeleteEntryRequest $request, Season $season, ContributionService $contributionService): JsonResponse
    {
        return $this->deleteEntry($request, $season, $contributionService);
    }

    /**
     * Withdraws the season's waiting delete, or rejects it as the owner.
     *
     * @param Season              $season
     * @param ContributionService $contributionService
     *
     * @return JsonResponse
     * @throws AuthorizationException
     */
    public function cancel(Season $season, ContributionService $contributionService): JsonResponse
    {
        return $this->cancelEntryDelete($season, $contributionService);
    }

    /**
     * Applies the season's waiting delete as the owner.
     *
     * @param Season              $season
     * @param ContributionService $contributionService
     *
     * @return JsonResponse
     * @throws AuthorizationException
     */
    public function approve(Season $season, ContributionService $contributionService): JsonResponse
    {
        return $this->approveEntryDelete($season, $contributionService);
    }

    /**
     * Restores the deleted season.
     *
     * @param TitleDeletionRequest $request
     * @param Season               $season
     * @param ContributionService  $contributionService
     *
     * @return JsonResponse
     * @throws AuthorizationException
     */
    public function restore(TitleDeletionRequest $request, Season $season, ContributionService $contributionService): JsonResponse
    {
        return $this->restoreEntry($request, $season, $contributionService);
    }
}
