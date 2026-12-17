<?php

namespace App\Http\Controllers\API\v1;

use App\Http\Requests\LockFieldRequest;
use App\Http\Requests\RefreshEntryRequest;
use App\Http\Requests\RevertChangeRequest;
use App\Http\Requests\StageTitleImageRequest;
use App\Http\Requests\UpdateTitleFieldsRequest;
use App\Models\ContributionChange;
use App\Models\FieldLock;
use App\Models\Manga;
use App\Services\ContributionService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

class MangaEditingController extends EntryEditingController
{
    /**
     * Returns the current value of every field people can edit.
     *
     * @param Manga $manga
     *
     * @return JsonResponse
     */
    public function edit(Manga $manga): JsonResponse
    {
        return $this->editEntry($manga);
    }

    /**
     * Returns the records a field of the manga can pick from.
     *
     * @param Manga $manga
     *
     * @return JsonResponse
     */
    public function search(Manga $manga): JsonResponse
    {
        return $this->searchEntry($manga);
    }

    /**
     * Returns how a drafted row of the manga reads.
     *
     * @param Manga $manga
     *
     * @return JsonResponse
     * @throws ValidationException
     */
    public function describeRow(Manga $manga): JsonResponse
    {
        return $this->describeEntryRow($manga);
    }

    /**
     * Stages an uploaded image so a change can add it to the manga.
     *
     * @param StageTitleImageRequest $request
     * @param Manga                  $manga
     *
     * @return JsonResponse
     * @throws ValidationException
     */
    public function stageImage(StageTitleImageRequest $request, Manga $manga): JsonResponse
    {
        return $this->stageEntryImage($request, $manga);
    }

    /**
     * Deletes an image the signed-in user uploaded and didn't send.
     *
     * @param Manga  $manga
     * @param string $upload
     *
     * @return JsonResponse
     */
    public function removeStagedImage(Manga $manga, string $upload): JsonResponse
    {
        return $this->removeStagedEntryImage($upload);
    }

    /**
     * Applies the signed-in user's changes, or keeps them for review.
     *
     * @param UpdateTitleFieldsRequest $request
     * @param Manga                    $manga
     * @param ContributionService      $contributionService
     *
     * @return JsonResponse
     * @throws ValidationException
     */
    public function update(UpdateTitleFieldsRequest $request, Manga $manga, ContributionService $contributionService): JsonResponse
    {
        return $this->updateEntry($request, $manga, $contributionService);
    }

    /**
     * Sets a change's field back to the value it replaced.
     *
     * @param RevertChangeRequest $request
     * @param Manga               $manga
     * @param ContributionChange  $contributionChange
     * @param ContributionService $contributionService
     *
     * @return JsonResponse
     */
    public function revert(RevertChangeRequest $request, Manga $manga, ContributionChange $contributionChange, ContributionService $contributionService): JsonResponse
    {
        return $this->revertEntryChange($request, $manga, $contributionChange, $contributionService);
    }

    /**
     * Returns the sources the manga can be refreshed from.
     *
     * @param Manga $manga
     *
     * @return JsonResponse
     */
    public function refreshSources(Manga $manga): JsonResponse
    {
        return $this->entryRefreshSources($manga);
    }

    /**
     * Refreshes the manga from the picked sources.
     *
     * @param RefreshEntryRequest $request
     * @param Manga               $manga
     *
     * @return JsonResponse
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function refresh(RefreshEntryRequest $request, Manga $manga): JsonResponse
    {
        return $this->refreshEntry($request, $manga);
    }

    /**
     * Returns the locks on the manga.
     *
     * @param Manga $manga
     *
     * @return JsonResponse
     */
    public function locks(Manga $manga): JsonResponse
    {
        return $this->entryLocks($manga);
    }

    /**
     * Returns the fields of the manga a lock can cover.
     *
     * @param Manga $manga
     *
     * @return JsonResponse
     */
    public function lockableFields(Manga $manga): JsonResponse
    {
        return $this->entryLockableFields($manga);
    }

    /**
     * Locks a field of the manga, or the whole manga.
     *
     * @param LockFieldRequest    $request
     * @param Manga               $manga
     * @param ContributionService $contributionService
     *
     * @return JsonResponse
     * @throws ValidationException
     */
    public function lock(LockFieldRequest $request, Manga $manga, ContributionService $contributionService): JsonResponse
    {
        return $this->lockEntry($request, $manga, $contributionService);
    }

    /**
     * Releases a lock on the manga.
     *
     * @param Manga               $manga
     * @param FieldLock           $fieldLock
     * @param ContributionService $contributionService
     *
     * @return JsonResponse
     */
    public function releaseLock(Manga $manga, FieldLock $fieldLock, ContributionService $contributionService): JsonResponse
    {
        return $this->releaseEntryLock($manga, $fieldLock, $contributionService);
    }
}
