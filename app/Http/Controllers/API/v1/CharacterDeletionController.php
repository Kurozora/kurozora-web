<?php

namespace App\Http\Controllers\API\v1;

use App\Http\Requests\DeleteEntryRequest;
use App\Http\Requests\TitleDeletionRequest;
use App\Models\Character;
use App\Services\ContributionService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;

class CharacterDeletionController extends EntryDeletionController
{
    /**
     * Returns the delete waiting to apply to the character.
     *
     * @param Character           $character
     * @param ContributionService $contributionService
     *
     * @return JsonResponse
     */
    public function show(Character $character, ContributionService $contributionService): JsonResponse
    {
        return $this->showPendingDelete($character, $contributionService);
    }

    /**
     * Deletes the character once the delay passes, or at once for the owner.
     *
     * @param DeleteEntryRequest  $request
     * @param Character           $character
     * @param ContributionService $contributionService
     *
     * @return JsonResponse
     * @throws AuthorizationException
     */
    public function delete(DeleteEntryRequest $request, Character $character, ContributionService $contributionService): JsonResponse
    {
        return $this->deleteEntry($request, $character, $contributionService);
    }

    /**
     * Withdraws or rejects the delete waiting to apply to the character.
     *
     * @param Character           $character
     * @param ContributionService $contributionService
     *
     * @return JsonResponse
     * @throws AuthorizationException
     */
    public function cancel(Character $character, ContributionService $contributionService): JsonResponse
    {
        return $this->cancelEntryDelete($character, $contributionService);
    }

    /**
     * Applies the delete waiting for the owner.
     *
     * @param Character           $character
     * @param ContributionService $contributionService
     *
     * @return JsonResponse
     * @throws AuthorizationException
     */
    public function approve(Character $character, ContributionService $contributionService): JsonResponse
    {
        return $this->approveEntryDelete($character, $contributionService);
    }

    /**
     * Restores a deleted character.
     *
     * @param TitleDeletionRequest $request
     * @param Character            $character
     * @param ContributionService  $contributionService
     *
     * @return JsonResponse
     * @throws AuthorizationException
     */
    public function restore(TitleDeletionRequest $request, Character $character, ContributionService $contributionService): JsonResponse
    {
        return $this->restoreEntry($request, $character, $contributionService);
    }
}
