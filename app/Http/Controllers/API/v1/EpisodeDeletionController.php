<?php

namespace App\Http\Controllers\API\v1;

use App\Http\Requests\DeleteEntryRequest;
use App\Http\Requests\TitleDeletionRequest;
use App\Models\Episode;
use App\Services\ContributionService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;

class EpisodeDeletionController extends EntryDeletionController
{
    /**
     * Returns the delete waiting to apply to the episode.
     *
     * @param Episode             $episode
     * @param ContributionService $contributionService
     *
     * @return JsonResponse
     */
    public function show(Episode $episode, ContributionService $contributionService): JsonResponse
    {
        return $this->showPendingDelete($episode, $contributionService);
    }

    /**
     * Schedules the episode's delete, or deletes it at once when the owner asks.
     *
     * @param DeleteEntryRequest  $request
     * @param Episode             $episode
     * @param ContributionService $contributionService
     *
     * @return JsonResponse
     * @throws AuthorizationException
     */
    public function delete(DeleteEntryRequest $request, Episode $episode, ContributionService $contributionService): JsonResponse
    {
        return $this->deleteEntry($request, $episode, $contributionService);
    }

    /**
     * Withdraws the episode's waiting delete, or rejects it as the owner.
     *
     * @param Episode             $episode
     * @param ContributionService $contributionService
     *
     * @return JsonResponse
     * @throws AuthorizationException
     */
    public function cancel(Episode $episode, ContributionService $contributionService): JsonResponse
    {
        return $this->cancelEntryDelete($episode, $contributionService);
    }

    /**
     * Applies the episode's waiting delete as the owner.
     *
     * @param Episode             $episode
     * @param ContributionService $contributionService
     *
     * @return JsonResponse
     * @throws AuthorizationException
     */
    public function approve(Episode $episode, ContributionService $contributionService): JsonResponse
    {
        return $this->approveEntryDelete($episode, $contributionService);
    }

    /**
     * Restores the deleted episode.
     *
     * @param TitleDeletionRequest $request
     * @param Episode              $episode
     * @param ContributionService  $contributionService
     *
     * @return JsonResponse
     * @throws AuthorizationException
     */
    public function restore(TitleDeletionRequest $request, Episode $episode, ContributionService $contributionService): JsonResponse
    {
        return $this->restoreEntry($request, $episode, $contributionService);
    }
}
