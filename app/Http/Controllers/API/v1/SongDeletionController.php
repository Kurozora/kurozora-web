<?php

namespace App\Http\Controllers\API\v1;

use App\Http\Requests\DeleteEntryRequest;
use App\Http\Requests\TitleDeletionRequest;
use App\Models\Song;
use App\Services\ContributionService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;

class SongDeletionController extends EntryDeletionController
{
    /**
     * Returns the delete waiting to apply to the song.
     *
     * @param Song                $song
     * @param ContributionService $contributionService
     *
     * @return JsonResponse
     */
    public function show(Song $song, ContributionService $contributionService): JsonResponse
    {
        return $this->showPendingDelete($song, $contributionService);
    }

    /**
     * Deletes the song once the delay passes, or at once for the owner.
     *
     * @param DeleteEntryRequest  $request
     * @param Song                $song
     * @param ContributionService $contributionService
     *
     * @return JsonResponse
     * @throws AuthorizationException
     */
    public function delete(DeleteEntryRequest $request, Song $song, ContributionService $contributionService): JsonResponse
    {
        return $this->deleteEntry($request, $song, $contributionService);
    }

    /**
     * Withdraws or rejects the delete waiting to apply to the song.
     *
     * @param Song                $song
     * @param ContributionService $contributionService
     *
     * @return JsonResponse
     * @throws AuthorizationException
     */
    public function cancel(Song $song, ContributionService $contributionService): JsonResponse
    {
        return $this->cancelEntryDelete($song, $contributionService);
    }

    /**
     * Applies the delete waiting for the owner.
     *
     * @param Song                $song
     * @param ContributionService $contributionService
     *
     * @return JsonResponse
     * @throws AuthorizationException
     */
    public function approve(Song $song, ContributionService $contributionService): JsonResponse
    {
        return $this->approveEntryDelete($song, $contributionService);
    }

    /**
     * Restores a deleted song.
     *
     * @param TitleDeletionRequest $request
     * @param Song                 $song
     * @param ContributionService  $contributionService
     *
     * @return JsonResponse
     * @throws AuthorizationException
     */
    public function restore(TitleDeletionRequest $request, Song $song, ContributionService $contributionService): JsonResponse
    {
        return $this->restoreEntry($request, $song, $contributionService);
    }
}
