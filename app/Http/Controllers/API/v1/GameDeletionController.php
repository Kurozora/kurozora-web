<?php

namespace App\Http\Controllers\API\v1;

use App\Http\Requests\DeleteEntryRequest;
use App\Http\Requests\TitleDeletionRequest;
use App\Models\Game;
use App\Services\ContributionService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;

class GameDeletionController extends EntryDeletionController
{
    /**
     * Returns the delete waiting to apply to the game.
     *
     * @param Game                $game
     * @param ContributionService $contributionService
     *
     * @return JsonResponse
     */
    public function show(Game $game, ContributionService $contributionService): JsonResponse
    {
        return $this->showPendingDelete($game, $contributionService);
    }

    /**
     * Deletes the game once the delay passes, or at once for the owner.
     *
     * @param DeleteEntryRequest  $request
     * @param Game                $game
     * @param ContributionService $contributionService
     *
     * @return JsonResponse
     * @throws AuthorizationException
     */
    public function delete(DeleteEntryRequest $request, Game $game, ContributionService $contributionService): JsonResponse
    {
        return $this->deleteEntry($request, $game, $contributionService);
    }

    /**
     * Withdraws or rejects the delete waiting to apply to the game.
     *
     * @param Game                $game
     * @param ContributionService $contributionService
     *
     * @return JsonResponse
     * @throws AuthorizationException
     */
    public function cancel(Game $game, ContributionService $contributionService): JsonResponse
    {
        return $this->cancelEntryDelete($game, $contributionService);
    }

    /**
     * Applies the delete waiting for the owner.
     *
     * @param Game                $game
     * @param ContributionService $contributionService
     *
     * @return JsonResponse
     * @throws AuthorizationException
     */
    public function approve(Game $game, ContributionService $contributionService): JsonResponse
    {
        return $this->approveEntryDelete($game, $contributionService);
    }

    /**
     * Restores a deleted game.
     *
     * @param TitleDeletionRequest $request
     * @param Game                 $game
     * @param ContributionService  $contributionService
     *
     * @return JsonResponse
     * @throws AuthorizationException
     */
    public function restore(TitleDeletionRequest $request, Game $game, ContributionService $contributionService): JsonResponse
    {
        return $this->restoreEntry($request, $game, $contributionService);
    }
}
