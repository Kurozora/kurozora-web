<?php

namespace App\Http\Controllers\API\v1;

use App\Http\Requests\MergeEntryRequest;
use App\Http\Requests\TitleDeletionRequest;
use App\Models\Game;
use App\Services\TitleMergeService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;

class GameMergeController extends EntryMergeController
{
    /**
     * Returns the merge waiting to apply to the game.
     *
     * @param Game              $game
     * @param TitleMergeService $titleMergeService
     *
     * @return JsonResponse
     */
    public function show(Game $game, TitleMergeService $titleMergeService): JsonResponse
    {
        return $this->showPendingMerge($game, $titleMergeService);
    }

    /**
     * Returns what merging the game into the one that stays would do.
     *
     * @param MergeEntryRequest $request
     * @param Game              $game
     * @param TitleMergeService $titleMergeService
     *
     * @return JsonResponse
     */
    public function plan(MergeEntryRequest $request, Game $game, TitleMergeService $titleMergeService): JsonResponse
    {
        return $this->planEntryMerge($request, $game, $titleMergeService);
    }

    /**
     * Merges the game into the one that stays once the delay passes, or at once for the owner.
     *
     * @param MergeEntryRequest $request
     * @param Game              $game
     * @param TitleMergeService $titleMergeService
     *
     * @return JsonResponse
     * @throws AuthorizationException
     */
    public function merge(MergeEntryRequest $request, Game $game, TitleMergeService $titleMergeService): JsonResponse
    {
        return $this->mergeEntry($request, $game, $titleMergeService);
    }

    /**
     * Withdraws or rejects the merge waiting to apply to the game.
     *
     * @param Game              $game
     * @param TitleMergeService $titleMergeService
     *
     * @return JsonResponse
     * @throws AuthorizationException
     */
    public function cancel(Game $game, TitleMergeService $titleMergeService): JsonResponse
    {
        return $this->cancelEntryMerge($game, $titleMergeService);
    }

    /**
     * Applies the merge waiting for the owner.
     *
     * @param Game              $game
     * @param TitleMergeService $titleMergeService
     *
     * @return JsonResponse
     * @throws AuthorizationException
     */
    public function approve(Game $game, TitleMergeService $titleMergeService): JsonResponse
    {
        return $this->approveEntryMerge($game, $titleMergeService);
    }

    /**
     * Undoes the merge that took the game away.
     *
     * @param TitleDeletionRequest $request
     * @param Game                 $game
     * @param TitleMergeService    $titleMergeService
     *
     * @return JsonResponse
     * @throws AuthorizationException
     */
    public function undo(TitleDeletionRequest $request, Game $game, TitleMergeService $titleMergeService): JsonResponse
    {
        return $this->undoEntryMerge($request, $game, $titleMergeService);
    }
}
