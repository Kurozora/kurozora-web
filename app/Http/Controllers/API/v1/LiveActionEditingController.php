<?php

namespace App\Http\Controllers\API\v1;

use App\Http\Requests\LockFieldRequest;
use App\Http\Requests\RevertChangeRequest;
use App\Http\Requests\StageTitleImageRequest;
use App\Http\Requests\UpdateTitleFieldsRequest;
use App\Models\ContributionChange;
use App\Models\FieldLock;
use App\Models\LiveAction;
use App\Services\ContributionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

class LiveActionEditingController extends EntryEditingController
{
    /**
     * Returns the current value of every field people can edit.
     *
     * @param LiveAction $liveAction
     *
     * @return JsonResponse
     */
    public function edit(LiveAction $liveAction): JsonResponse
    {
        return $this->editEntry($liveAction);
    }

    /**
     * Returns the records a field of the live action can pick from.
     *
     * @param LiveAction $liveAction
     *
     * @return JsonResponse
     */
    public function search(LiveAction $liveAction): JsonResponse
    {
        return $this->searchEntry($liveAction);
    }

    /**
     * Returns how a drafted row of the live action reads.
     *
     * @param LiveAction $liveAction
     *
     * @return JsonResponse
     * @throws ValidationException
     */
    public function describeRow(LiveAction $liveAction): JsonResponse
    {
        return $this->describeEntryRow($liveAction);
    }

    /**
     * Stages an uploaded image so a change can add it to the live action.
     *
     * @param StageTitleImageRequest $request
     * @param LiveAction             $liveAction
     *
     * @return JsonResponse
     * @throws ValidationException
     */
    public function stageImage(StageTitleImageRequest $request, LiveAction $liveAction): JsonResponse
    {
        return $this->stageEntryImage($request, $liveAction);
    }

    /**
     * Deletes an image the signed-in user uploaded and didn't send.
     *
     * @param LiveAction $liveAction
     * @param string     $upload
     *
     * @return JsonResponse
     */
    public function removeStagedImage(LiveAction $liveAction, string $upload): JsonResponse
    {
        return $this->removeStagedEntryImage($upload);
    }

    /**
     * Applies the signed-in user's changes, or keeps them for review.
     *
     * @param UpdateTitleFieldsRequest $request
     * @param LiveAction               $liveAction
     * @param ContributionService      $contributionService
     *
     * @return JsonResponse
     * @throws ValidationException
     */
    public function update(UpdateTitleFieldsRequest $request, LiveAction $liveAction, ContributionService $contributionService): JsonResponse
    {
        return $this->updateEntry($request, $liveAction, $contributionService);
    }

    /**
     * Sets a change's field back to the value it replaced.
     *
     * @param RevertChangeRequest $request
     * @param LiveAction          $liveAction
     * @param ContributionChange  $contributionChange
     * @param ContributionService $contributionService
     *
     * @return JsonResponse
     */
    public function revert(RevertChangeRequest $request, LiveAction $liveAction, ContributionChange $contributionChange, ContributionService $contributionService): JsonResponse
    {
        return $this->revertEntryChange($request, $liveAction, $contributionChange, $contributionService);
    }

    /**
     * Returns the locks on the live action.
     *
     * @param LiveAction $liveAction
     *
     * @return JsonResponse
     */
    public function locks(LiveAction $liveAction): JsonResponse
    {
        return $this->entryLocks($liveAction);
    }

    /**
     * Returns the fields of the live action a lock can cover.
     *
     * @param LiveAction $liveAction
     *
     * @return JsonResponse
     */
    public function lockableFields(LiveAction $liveAction): JsonResponse
    {
        return $this->entryLockableFields($liveAction);
    }

    /**
     * Locks a field of the live action, or the whole live action.
     *
     * @param LockFieldRequest    $request
     * @param LiveAction          $liveAction
     * @param ContributionService $contributionService
     *
     * @return JsonResponse
     * @throws ValidationException
     */
    public function lock(LockFieldRequest $request, LiveAction $liveAction, ContributionService $contributionService): JsonResponse
    {
        return $this->lockEntry($request, $liveAction, $contributionService);
    }

    /**
     * Releases a lock on the live action.
     *
     * @param LiveAction          $liveAction
     * @param FieldLock           $fieldLock
     * @param ContributionService $contributionService
     *
     * @return JsonResponse
     */
    public function releaseLock(LiveAction $liveAction, FieldLock $fieldLock, ContributionService $contributionService): JsonResponse
    {
        return $this->releaseEntryLock($liveAction, $fieldLock, $contributionService);
    }
}
