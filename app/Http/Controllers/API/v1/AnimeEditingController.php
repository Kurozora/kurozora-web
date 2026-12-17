<?php

namespace App\Http\Controllers\API\v1;

use App\Http\Requests\CreateEntryRequest;
use App\Http\Requests\LockFieldRequest;
use App\Http\Requests\RefreshEntryRequest;
use App\Http\Requests\RevertChangeRequest;
use App\Http\Requests\StageTitleImageRequest;
use App\Http\Requests\UpdateTitleFieldsRequest;
use App\Models\Anime;
use App\Models\ContributionChange;
use App\Models\FieldLock;
use App\Models\Season;
use App\Services\ContributionService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

class AnimeEditingController extends EntryEditingController
{
    /**
     * Returns the current value of every field people can edit.
     *
     * @param Anime $anime
     *
     * @return JsonResponse
     */
    public function edit(Anime $anime): JsonResponse
    {
        return $this->editEntry($anime);
    }

    /**
     * Returns the records a field of the anime can pick from.
     *
     * @param Anime $anime
     *
     * @return JsonResponse
     */
    public function search(Anime $anime): JsonResponse
    {
        return $this->searchEntry($anime);
    }

    /**
     * Returns how a drafted row of the anime reads.
     *
     * @param Anime $anime
     *
     * @return JsonResponse
     * @throws ValidationException
     */
    public function describeRow(Anime $anime): JsonResponse
    {
        return $this->describeEntryRow($anime);
    }

    /**
     * Stages an uploaded image so a change can add it to the anime.
     *
     * @param StageTitleImageRequest $request
     * @param Anime                  $anime
     *
     * @return JsonResponse
     * @throws ValidationException
     */
    public function stageImage(StageTitleImageRequest $request, Anime $anime): JsonResponse
    {
        return $this->stageEntryImage($request, $anime);
    }

    /**
     * Deletes an image the signed-in user uploaded and didn't send.
     *
     * @param Anime  $anime
     * @param string $upload
     *
     * @return JsonResponse
     */
    public function removeStagedImage(Anime $anime, string $upload): JsonResponse
    {
        return $this->removeStagedEntryImage($upload);
    }

    /**
     * Applies the signed-in user's changes, or keeps them for review.
     *
     * @param UpdateTitleFieldsRequest $request
     * @param Anime                    $anime
     * @param ContributionService      $contributionService
     *
     * @return JsonResponse
     * @throws ValidationException
     */
    public function update(UpdateTitleFieldsRequest $request, Anime $anime, ContributionService $contributionService): JsonResponse
    {
        return $this->updateEntry($request, $anime, $contributionService);
    }

    /**
     * Adds a season to the anime, or keeps it for review as a suggestion.
     *
     * @param CreateEntryRequest  $request
     * @param Anime               $anime
     * @param ContributionService $contributionService
     *
     * @return JsonResponse
     * @throws ValidationException
     */
    public function createSeason(CreateEntryRequest $request, Anime $anime, ContributionService $contributionService): JsonResponse
    {
        return $this->createEntry($request, new Season(['anime_id' => $anime->id]), $contributionService);
    }

    /**
     * Returns the fields of a new season of the anime.
     *
     * @param Anime $anime
     *
     * @return JsonResponse
     */
    public function newSeason(Anime $anime): JsonResponse
    {
        return $this->newChildEntry(new Season, $anime);
    }

    /**
     * Sets a change's field back to the value it replaced.
     *
     * @param RevertChangeRequest $request
     * @param Anime               $anime
     * @param ContributionChange  $contributionChange
     * @param ContributionService $contributionService
     *
     * @return JsonResponse
     */
    public function revert(RevertChangeRequest $request, Anime $anime, ContributionChange $contributionChange, ContributionService $contributionService): JsonResponse
    {
        return $this->revertEntryChange($request, $anime, $contributionChange, $contributionService);
    }

    /**
     * Returns the sources the anime can be refreshed from.
     *
     * @param Anime $anime
     *
     * @return JsonResponse
     */
    public function refreshSources(Anime $anime): JsonResponse
    {
        return $this->entryRefreshSources($anime);
    }

    /**
     * Refreshes the anime from the picked sources.
     *
     * @param RefreshEntryRequest $request
     * @param Anime               $anime
     *
     * @return JsonResponse
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function refresh(RefreshEntryRequest $request, Anime $anime): JsonResponse
    {
        return $this->refreshEntry($request, $anime);
    }

    /**
     * Returns the locks on the anime.
     *
     * @param Anime $anime
     *
     * @return JsonResponse
     */
    public function locks(Anime $anime): JsonResponse
    {
        return $this->entryLocks($anime);
    }

    /**
     * Returns the fields of the anime a lock can cover.
     *
     * @param Anime $anime
     *
     * @return JsonResponse
     */
    public function lockableFields(Anime $anime): JsonResponse
    {
        return $this->entryLockableFields($anime);
    }

    /**
     * Locks a field of the anime, or the whole anime.
     *
     * @param LockFieldRequest    $request
     * @param Anime               $anime
     * @param ContributionService $contributionService
     *
     * @return JsonResponse
     * @throws ValidationException
     */
    public function lock(LockFieldRequest $request, Anime $anime, ContributionService $contributionService): JsonResponse
    {
        return $this->lockEntry($request, $anime, $contributionService);
    }

    /**
     * Releases a lock on the anime.
     *
     * @param Anime               $anime
     * @param FieldLock           $fieldLock
     * @param ContributionService $contributionService
     *
     * @return JsonResponse
     */
    public function releaseLock(Anime $anime, FieldLock $fieldLock, ContributionService $contributionService): JsonResponse
    {
        return $this->releaseEntryLock($anime, $fieldLock, $contributionService);
    }
}
