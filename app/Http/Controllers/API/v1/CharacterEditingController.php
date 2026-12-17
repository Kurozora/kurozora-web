<?php

namespace App\Http\Controllers\API\v1;

use App\Http\Requests\LockFieldRequest;
use App\Http\Requests\RefreshEntryRequest;
use App\Http\Requests\RevertChangeRequest;
use App\Http\Requests\StageTitleImageRequest;
use App\Http\Requests\UpdateTitleFieldsRequest;
use App\Models\Character;
use App\Models\ContributionChange;
use App\Models\FieldLock;
use App\Services\ContributionService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

class CharacterEditingController extends EntryEditingController
{
    /**
     * Returns the current value of every field people can edit.
     *
     * @param Character $character
     *
     * @return JsonResponse
     */
    public function edit(Character $character): JsonResponse
    {
        return $this->editEntry($character);
    }

    /**
     * Returns the records a field of the character can pick from.
     *
     * @param Character $character
     *
     * @return JsonResponse
     */
    public function search(Character $character): JsonResponse
    {
        return $this->searchEntry($character);
    }

    /**
     * Returns how a drafted row of the character reads.
     *
     * @param Character $character
     *
     * @return JsonResponse
     * @throws ValidationException
     */
    public function describeRow(Character $character): JsonResponse
    {
        return $this->describeEntryRow($character);
    }

    /**
     * Stages an uploaded image so a change can add it to the character.
     *
     * @param StageTitleImageRequest $request
     * @param Character              $character
     *
     * @return JsonResponse
     * @throws ValidationException
     */
    public function stageImage(StageTitleImageRequest $request, Character $character): JsonResponse
    {
        return $this->stageEntryImage($request, $character);
    }

    /**
     * Deletes an image the signed-in user uploaded and didn't send.
     *
     * @param Character $character
     * @param string    $upload
     *
     * @return JsonResponse
     */
    public function removeStagedImage(Character $character, string $upload): JsonResponse
    {
        return $this->removeStagedEntryImage($upload);
    }

    /**
     * Applies the signed-in user's changes, or keeps them for review.
     *
     * @param UpdateTitleFieldsRequest $request
     * @param Character                $character
     * @param ContributionService      $contributionService
     *
     * @return JsonResponse
     * @throws ValidationException
     */
    public function update(UpdateTitleFieldsRequest $request, Character $character, ContributionService $contributionService): JsonResponse
    {
        return $this->updateEntry($request, $character, $contributionService);
    }

    /**
     * Sets a change's field back to the value it replaced.
     *
     * @param RevertChangeRequest $request
     * @param Character           $character
     * @param ContributionChange  $contributionChange
     * @param ContributionService $contributionService
     *
     * @return JsonResponse
     */
    public function revert(RevertChangeRequest $request, Character $character, ContributionChange $contributionChange, ContributionService $contributionService): JsonResponse
    {
        return $this->revertEntryChange($request, $character, $contributionChange, $contributionService);
    }

    /**
     * Returns the sources the character can be refreshed from.
     *
     * @param Character $character
     *
     * @return JsonResponse
     */
    public function refreshSources(Character $character): JsonResponse
    {
        return $this->entryRefreshSources($character);
    }

    /**
     * Refreshes the character from the picked sources.
     *
     * @param RefreshEntryRequest $request
     * @param Character           $character
     *
     * @return JsonResponse
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function refresh(RefreshEntryRequest $request, Character $character): JsonResponse
    {
        return $this->refreshEntry($request, $character);
    }

    /**
     * Returns the locks on the character.
     *
     * @param Character $character
     *
     * @return JsonResponse
     */
    public function locks(Character $character): JsonResponse
    {
        return $this->entryLocks($character);
    }

    /**
     * Returns the fields of the character a lock can cover.
     *
     * @param Character $character
     *
     * @return JsonResponse
     */
    public function lockableFields(Character $character): JsonResponse
    {
        return $this->entryLockableFields($character);
    }

    /**
     * Locks a field of the character, or the whole character.
     *
     * @param LockFieldRequest    $request
     * @param Character           $character
     * @param ContributionService $contributionService
     *
     * @return JsonResponse
     * @throws ValidationException
     */
    public function lock(LockFieldRequest $request, Character $character, ContributionService $contributionService): JsonResponse
    {
        return $this->lockEntry($request, $character, $contributionService);
    }

    /**
     * Releases a lock on the character.
     *
     * @param Character           $character
     * @param FieldLock           $fieldLock
     * @param ContributionService $contributionService
     *
     * @return JsonResponse
     */
    public function releaseLock(Character $character, FieldLock $fieldLock, ContributionService $contributionService): JsonResponse
    {
        return $this->releaseEntryLock($character, $fieldLock, $contributionService);
    }
}
