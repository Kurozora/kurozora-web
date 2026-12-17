<?php

namespace App\Http\Controllers\API\v1;

use App\Http\Requests\LockFieldRequest;
use App\Http\Requests\RefreshEntryRequest;
use App\Http\Requests\RevertChangeRequest;
use App\Http\Requests\StageTitleImageRequest;
use App\Http\Requests\UpdateTitleFieldsRequest;
use App\Models\ContributionChange;
use App\Models\FieldLock;
use App\Models\Game;
use App\Services\ContributionService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

class GameEditingController extends EntryEditingController
{
    /**
     * Returns the current value of every field people can edit.
     *
     * @param Game $game
     *
     * @return JsonResponse
     */
    public function edit(Game $game): JsonResponse
    {
        return $this->editEntry($game);
    }

    /**
     * Returns the records a field of the game can pick from.
     *
     * @param Game $game
     *
     * @return JsonResponse
     */
    public function search(Game $game): JsonResponse
    {
        return $this->searchEntry($game);
    }

    /**
     * Returns how a drafted row of the game reads.
     *
     * @param Game $game
     *
     * @return JsonResponse
     * @throws ValidationException
     */
    public function describeRow(Game $game): JsonResponse
    {
        return $this->describeEntryRow($game);
    }

    /**
     * Stages an uploaded image so a change can add it to the game.
     *
     * @param StageTitleImageRequest $request
     * @param Game                   $game
     *
     * @return JsonResponse
     * @throws ValidationException
     */
    public function stageImage(StageTitleImageRequest $request, Game $game): JsonResponse
    {
        return $this->stageEntryImage($request, $game);
    }

    /**
     * Deletes an image the signed-in user uploaded and didn't send.
     *
     * @param Game   $game
     * @param string $upload
     *
     * @return JsonResponse
     */
    public function removeStagedImage(Game $game, string $upload): JsonResponse
    {
        return $this->removeStagedEntryImage($upload);
    }

    /**
     * Applies the signed-in user's changes, or keeps them for review.
     *
     * @param UpdateTitleFieldsRequest $request
     * @param Game                     $game
     * @param ContributionService      $contributionService
     *
     * @return JsonResponse
     * @throws ValidationException
     */
    public function update(UpdateTitleFieldsRequest $request, Game $game, ContributionService $contributionService): JsonResponse
    {
        return $this->updateEntry($request, $game, $contributionService);
    }

    /**
     * Sets a change's field back to the value it replaced.
     *
     * @param RevertChangeRequest $request
     * @param Game                $game
     * @param ContributionChange  $contributionChange
     * @param ContributionService $contributionService
     *
     * @return JsonResponse
     */
    public function revert(RevertChangeRequest $request, Game $game, ContributionChange $contributionChange, ContributionService $contributionService): JsonResponse
    {
        return $this->revertEntryChange($request, $game, $contributionChange, $contributionService);
    }

    /**
     * Returns the sources the game can be refreshed from.
     *
     * @param Game $game
     *
     * @return JsonResponse
     */
    public function refreshSources(Game $game): JsonResponse
    {
        return $this->entryRefreshSources($game);
    }

    /**
     * Refreshes the game from the picked sources.
     *
     * @param RefreshEntryRequest $request
     * @param Game                $game
     *
     * @return JsonResponse
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function refresh(RefreshEntryRequest $request, Game $game): JsonResponse
    {
        return $this->refreshEntry($request, $game);
    }

    /**
     * Returns the locks on the game.
     *
     * @param Game $game
     *
     * @return JsonResponse
     */
    public function locks(Game $game): JsonResponse
    {
        return $this->entryLocks($game);
    }

    /**
     * Returns the fields of the game a lock can cover.
     *
     * @param Game $game
     *
     * @return JsonResponse
     */
    public function lockableFields(Game $game): JsonResponse
    {
        return $this->entryLockableFields($game);
    }

    /**
     * Locks a field of the game, or the whole game.
     *
     * @param LockFieldRequest    $request
     * @param Game                $game
     * @param ContributionService $contributionService
     *
     * @return JsonResponse
     * @throws ValidationException
     */
    public function lock(LockFieldRequest $request, Game $game, ContributionService $contributionService): JsonResponse
    {
        return $this->lockEntry($request, $game, $contributionService);
    }

    /**
     * Releases a lock on the game.
     *
     * @param Game                $game
     * @param FieldLock           $fieldLock
     * @param ContributionService $contributionService
     *
     * @return JsonResponse
     */
    public function releaseLock(Game $game, FieldLock $fieldLock, ContributionService $contributionService): JsonResponse
    {
        return $this->releaseEntryLock($game, $fieldLock, $contributionService);
    }
}
