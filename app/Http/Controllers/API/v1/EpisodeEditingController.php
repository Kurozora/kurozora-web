<?php

namespace App\Http\Controllers\API\v1;

use App\Http\Requests\LockFieldRequest;
use App\Http\Requests\RevertChangeRequest;
use App\Http\Requests\StageTitleImageRequest;
use App\Http\Requests\UpdateTitleFieldsRequest;
use App\Models\ContributionChange;
use App\Models\Episode;
use App\Models\FieldLock;
use App\Services\ContributionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

class EpisodeEditingController extends EntryEditingController
{
    /**
     * Returns the current value of every field of the episode people can edit.
     *
     * @param Episode $episode
     *
     * @return JsonResponse
     */
    public function edit(Episode $episode): JsonResponse
    {
        return $this->editEntry($episode);
    }

    /**
     * Returns the records a field of the episode can pick from.
     *
     * @param Episode $episode
     *
     * @return JsonResponse
     */
    public function search(Episode $episode): JsonResponse
    {
        return $this->searchEntry($episode);
    }

    /**
     * Returns how a drafted row of the episode reads.
     *
     * @param Episode $episode
     *
     * @return JsonResponse
     * @throws ValidationException
     */
    public function describeRow(Episode $episode): JsonResponse
    {
        return $this->describeEntryRow($episode);
    }

    /**
     * Stages an uploaded image so a change can add it to the episode.
     *
     * @param StageTitleImageRequest $request
     * @param Episode                $episode
     *
     * @return JsonResponse
     * @throws ValidationException
     */
    public function stageImage(StageTitleImageRequest $request, Episode $episode): JsonResponse
    {
        return $this->stageEntryImage($request, $episode);
    }

    /**
     * Deletes an image the signed-in user uploaded and didn't send.
     *
     * @param Episode $episode
     * @param string  $upload
     *
     * @return JsonResponse
     */
    public function removeStagedImage(Episode $episode, string $upload): JsonResponse
    {
        return $this->removeStagedEntryImage($upload);
    }

    /**
     * Applies the signed-in user's changes to the episode, or keeps them for review.
     *
     * @param UpdateTitleFieldsRequest $request
     * @param Episode                  $episode
     * @param ContributionService      $contributionService
     *
     * @return JsonResponse
     * @throws ValidationException
     */
    public function update(UpdateTitleFieldsRequest $request, Episode $episode, ContributionService $contributionService): JsonResponse
    {
        return $this->updateEntry($request, $episode, $contributionService);
    }

    /**
     * Sets a change's field on the episode back to the value it replaced.
     *
     * @param RevertChangeRequest $request
     * @param Episode             $episode
     * @param ContributionChange  $contributionChange
     * @param ContributionService $contributionService
     *
     * @return JsonResponse
     */
    public function revert(RevertChangeRequest $request, Episode $episode, ContributionChange $contributionChange, ContributionService $contributionService): JsonResponse
    {
        return $this->revertEntryChange($request, $episode, $contributionChange, $contributionService);
    }

    /**
     * Returns the locks on the episode.
     *
     * @param Episode $episode
     *
     * @return JsonResponse
     */
    public function locks(Episode $episode): JsonResponse
    {
        return $this->entryLocks($episode);
    }

    /**
     * Returns the fields of the episode a lock can cover.
     *
     * @param Episode $episode
     *
     * @return JsonResponse
     */
    public function lockableFields(Episode $episode): JsonResponse
    {
        return $this->entryLockableFields($episode);
    }

    /**
     * Locks a field of the episode, or the whole episode.
     *
     * @param LockFieldRequest    $request
     * @param Episode             $episode
     * @param ContributionService $contributionService
     *
     * @return JsonResponse
     * @throws ValidationException
     */
    public function lock(LockFieldRequest $request, Episode $episode, ContributionService $contributionService): JsonResponse
    {
        return $this->lockEntry($request, $episode, $contributionService);
    }

    /**
     * Releases a lock on the episode.
     *
     * @param Episode             $episode
     * @param FieldLock           $fieldLock
     * @param ContributionService $contributionService
     *
     * @return JsonResponse
     */
    public function releaseLock(Episode $episode, FieldLock $fieldLock, ContributionService $contributionService): JsonResponse
    {
        return $this->releaseEntryLock($episode, $fieldLock, $contributionService);
    }
}
