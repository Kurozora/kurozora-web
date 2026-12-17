<?php

namespace App\Http\Controllers\API\v1;

use App\Http\Requests\GetPaginatedRequest;
use App\Http\Requests\LockFieldRequest;
use App\Http\Requests\RevertChangeRequest;
use App\Http\Requests\StageTitleImageRequest;
use App\Http\Requests\UpdateTitleFieldsRequest;
use App\Models\ContributionChange;
use App\Models\FieldLock;
use App\Services\ContributionService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Throwable;

abstract class LookupEditingController extends EntryEditingController
{
    /**
     * The model of the kind the controller edits.
     *
     * @var string
     */
    const string MODEL = '';

    /**
     * Returns the current value of every field people can edit.
     *
     * @param string $entryKey
     *
     * @return JsonResponse
     */
    public function edit(string $entryKey): JsonResponse
    {
        return $this->editEntry($this->routeEntry($entryKey));
    }

    /**
     * Returns the records a field of the entry can pick from.
     *
     * @param string $entryKey
     *
     * @return JsonResponse
     */
    public function search(string $entryKey): JsonResponse
    {
        return $this->searchEntry($this->routeEntry($entryKey));
    }

    /**
     * Returns how a drafted row of the entry reads.
     *
     * @param string $entryKey
     *
     * @return JsonResponse
     * @throws ValidationException
     */
    public function describeRow(string $entryKey): JsonResponse
    {
        return $this->describeEntryRow($this->routeEntry($entryKey));
    }

    /**
     * Stages an uploaded image so a change can add it to the entry.
     *
     * @param StageTitleImageRequest $request
     * @param string                 $entryKey
     *
     * @return JsonResponse
     * @throws Throwable
     */
    public function stageImage(StageTitleImageRequest $request, string $entryKey): JsonResponse
    {
        return $this->stageEntryImage($request, $this->routeEntry($entryKey));
    }

    /**
     * Removes an image staged for the entry.
     *
     * @param string $entryKey
     * @param string $upload
     *
     * @return JsonResponse
     */
    public function removeStagedImage(string $entryKey, string $upload): JsonResponse
    {
        $this->routeEntry($entryKey);

        return $this->removeStagedEntryImage($upload);
    }

    /**
     * Submits changes to the entry.
     *
     * @param UpdateTitleFieldsRequest $request
     * @param string                   $entryKey
     * @param ContributionService      $contributionService
     *
     * @return JsonResponse
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function update(UpdateTitleFieldsRequest $request, string $entryKey, ContributionService $contributionService): JsonResponse
    {
        return $this->updateEntry($request, $this->routeEntry($entryKey), $contributionService);
    }

    /**
     * Returns the applied changes of the entry.
     *
     * @param GetPaginatedRequest $request
     * @param string              $entryKey
     *
     * @return JsonResponse
     */
    public function history(GetPaginatedRequest $request, string $entryKey): JsonResponse
    {
        return app(HistoryController::class)->entry($request, $this->routeEntry($entryKey));
    }

    /**
     * Sets a field of the entry back to the value a change replaced.
     *
     * @param RevertChangeRequest $request
     * @param string              $entryKey
     * @param ContributionChange  $contributionChange
     * @param ContributionService $contributionService
     *
     * @return JsonResponse
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function revert(RevertChangeRequest $request, string $entryKey, ContributionChange $contributionChange, ContributionService $contributionService): JsonResponse
    {
        return $this->revertEntryChange($request, $this->routeEntry($entryKey), $contributionChange, $contributionService);
    }

    /**
     * Returns the locks on the entry.
     *
     * @param string $entryKey
     *
     * @return JsonResponse
     */
    public function locks(string $entryKey): JsonResponse
    {
        return $this->entryLocks($this->routeEntry($entryKey));
    }

    /**
     * Returns the fields of the entry a lock can cover.
     *
     * @param string $entryKey
     *
     * @return JsonResponse
     */
    public function lockableFields(string $entryKey): JsonResponse
    {
        return $this->entryLockableFields($this->routeEntry($entryKey));
    }

    /**
     * Locks a field of the entry, or the whole entry.
     *
     * @param LockFieldRequest    $request
     * @param string              $entryKey
     * @param ContributionService $contributionService
     *
     * @return JsonResponse
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function lock(LockFieldRequest $request, string $entryKey, ContributionService $contributionService): JsonResponse
    {
        return $this->lockEntry($request, $this->routeEntry($entryKey), $contributionService);
    }

    /**
     * Releases a lock on the entry.
     *
     * @param string              $entryKey
     * @param FieldLock           $fieldLock
     * @param ContributionService $contributionService
     *
     * @return JsonResponse
     * @throws AuthorizationException
     */
    public function releaseLock(string $entryKey, FieldLock $fieldLock, ContributionService $contributionService): JsonResponse
    {
        return $this->releaseEntryLock($this->routeEntry($entryKey), $fieldLock, $contributionService);
    }

    /**
     * The entry with the route key, if the user can edit its kind.
     *
     * @param string $entryKey
     *
     * @return Model
     */
    protected function routeEntry(string $entryKey): Model
    {
        $modelClass = static::MODEL;
        abort_unless($modelClass::isContributionEditableBy(auth()->user()), 403);

        /** @var Model $model */
        $model = new $modelClass;
        $entry = $model->newQueryWithoutScopes()
            ->where($model->qualifyColumn($model->getKeyName()), '=', $entryKey)
            ->first();

        if ($entry === null) {
            throw (new ModelNotFoundException)->setModel($modelClass, [$entryKey]);
        }

        return $entry;
    }
}
