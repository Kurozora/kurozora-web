<?php

namespace App\Http\Controllers\API\v1;

use App\Http\Requests\DeleteEntryRequest;
use App\Http\Requests\TitleDeletionRequest;
use App\Models\Manga;
use App\Services\ContributionService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;

class MangaDeletionController extends EntryDeletionController
{
    /**
     * Returns the delete waiting to apply to the manga.
     *
     * @param Manga               $manga
     * @param ContributionService $contributionService
     *
     * @return JsonResponse
     */
    public function show(Manga $manga, ContributionService $contributionService): JsonResponse
    {
        return $this->showPendingDelete($manga, $contributionService);
    }

    /**
     * Deletes the manga once the delay passes, or at once for the owner.
     *
     * @param DeleteEntryRequest  $request
     * @param Manga               $manga
     * @param ContributionService $contributionService
     *
     * @return JsonResponse
     * @throws AuthorizationException
     */
    public function delete(DeleteEntryRequest $request, Manga $manga, ContributionService $contributionService): JsonResponse
    {
        return $this->deleteEntry($request, $manga, $contributionService);
    }

    /**
     * Withdraws or rejects the delete waiting to apply to the manga.
     *
     * @param Manga               $manga
     * @param ContributionService $contributionService
     *
     * @return JsonResponse
     * @throws AuthorizationException
     */
    public function cancel(Manga $manga, ContributionService $contributionService): JsonResponse
    {
        return $this->cancelEntryDelete($manga, $contributionService);
    }

    /**
     * Applies the delete waiting for the owner.
     *
     * @param Manga               $manga
     * @param ContributionService $contributionService
     *
     * @return JsonResponse
     * @throws AuthorizationException
     */
    public function approve(Manga $manga, ContributionService $contributionService): JsonResponse
    {
        return $this->approveEntryDelete($manga, $contributionService);
    }

    /**
     * Restores a deleted manga.
     *
     * @param TitleDeletionRequest $request
     * @param Manga                $manga
     * @param ContributionService  $contributionService
     *
     * @return JsonResponse
     * @throws AuthorizationException
     */
    public function restore(TitleDeletionRequest $request, Manga $manga, ContributionService $contributionService): JsonResponse
    {
        return $this->restoreEntry($request, $manga, $contributionService);
    }
}
