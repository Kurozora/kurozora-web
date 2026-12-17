<?php

namespace App\Http\Controllers\API\v1;

use App\Http\Requests\LockFieldRequest;
use App\Http\Requests\RefreshEntryRequest;
use App\Http\Requests\RevertChangeRequest;
use App\Http\Requests\StageTitleImageRequest;
use App\Http\Requests\UpdateTitleFieldsRequest;
use App\Models\ContributionChange;
use App\Models\FieldLock;
use App\Models\Person;
use App\Services\ContributionService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

class PersonEditingController extends EntryEditingController
{
    /**
     * Returns the current value of every field people can edit.
     *
     * @param Person $person
     *
     * @return JsonResponse
     */
    public function edit(Person $person): JsonResponse
    {
        return $this->editEntry($person);
    }

    /**
     * Returns the records a field of the person can pick from.
     *
     * @param Person $person
     *
     * @return JsonResponse
     */
    public function search(Person $person): JsonResponse
    {
        return $this->searchEntry($person);
    }

    /**
     * Returns how a drafted row of the person reads.
     *
     * @param Person $person
     *
     * @return JsonResponse
     * @throws ValidationException
     */
    public function describeRow(Person $person): JsonResponse
    {
        return $this->describeEntryRow($person);
    }

    /**
     * Stages an uploaded image so a change can add it to the person.
     *
     * @param StageTitleImageRequest $request
     * @param Person                 $person
     *
     * @return JsonResponse
     * @throws ValidationException
     */
    public function stageImage(StageTitleImageRequest $request, Person $person): JsonResponse
    {
        return $this->stageEntryImage($request, $person);
    }

    /**
     * Deletes an image the signed-in user uploaded and didn't send.
     *
     * @param Person $person
     * @param string $upload
     *
     * @return JsonResponse
     */
    public function removeStagedImage(Person $person, string $upload): JsonResponse
    {
        return $this->removeStagedEntryImage($upload);
    }

    /**
     * Applies the signed-in user's changes, or keeps them for review.
     *
     * @param UpdateTitleFieldsRequest $request
     * @param Person                   $person
     * @param ContributionService      $contributionService
     *
     * @return JsonResponse
     * @throws ValidationException
     */
    public function update(UpdateTitleFieldsRequest $request, Person $person, ContributionService $contributionService): JsonResponse
    {
        return $this->updateEntry($request, $person, $contributionService);
    }

    /**
     * Sets a change's field back to the value it replaced.
     *
     * @param RevertChangeRequest $request
     * @param Person              $person
     * @param ContributionChange  $contributionChange
     * @param ContributionService $contributionService
     *
     * @return JsonResponse
     */
    public function revert(RevertChangeRequest $request, Person $person, ContributionChange $contributionChange, ContributionService $contributionService): JsonResponse
    {
        return $this->revertEntryChange($request, $person, $contributionChange, $contributionService);
    }

    /**
     * Returns the sources the person can be refreshed from.
     *
     * @param Person $person
     *
     * @return JsonResponse
     */
    public function refreshSources(Person $person): JsonResponse
    {
        return $this->entryRefreshSources($person);
    }

    /**
     * Refreshes the person from the picked sources.
     *
     * @param RefreshEntryRequest $request
     * @param Person              $person
     *
     * @return JsonResponse
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function refresh(RefreshEntryRequest $request, Person $person): JsonResponse
    {
        return $this->refreshEntry($request, $person);
    }

    /**
     * Returns the locks on the person.
     *
     * @param Person $person
     *
     * @return JsonResponse
     */
    public function locks(Person $person): JsonResponse
    {
        return $this->entryLocks($person);
    }

    /**
     * Returns the fields of the person a lock can cover.
     *
     * @param Person $person
     *
     * @return JsonResponse
     */
    public function lockableFields(Person $person): JsonResponse
    {
        return $this->entryLockableFields($person);
    }

    /**
     * Locks a field of the person, or the whole person.
     *
     * @param LockFieldRequest    $request
     * @param Person              $person
     * @param ContributionService $contributionService
     *
     * @return JsonResponse
     * @throws ValidationException
     */
    public function lock(LockFieldRequest $request, Person $person, ContributionService $contributionService): JsonResponse
    {
        return $this->lockEntry($request, $person, $contributionService);
    }

    /**
     * Releases a lock on the person.
     *
     * @param Person              $person
     * @param FieldLock           $fieldLock
     * @param ContributionService $contributionService
     *
     * @return JsonResponse
     */
    public function releaseLock(Person $person, FieldLock $fieldLock, ContributionService $contributionService): JsonResponse
    {
        return $this->releaseEntryLock($person, $fieldLock, $contributionService);
    }
}
