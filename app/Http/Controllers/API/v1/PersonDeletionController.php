<?php

namespace App\Http\Controllers\API\v1;

use App\Http\Requests\DeleteEntryRequest;
use App\Http\Requests\TitleDeletionRequest;
use App\Models\Person;
use App\Services\ContributionService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;

class PersonDeletionController extends EntryDeletionController
{
    /**
     * Returns the delete waiting to apply to the person.
     *
     * @param Person              $person
     * @param ContributionService $contributionService
     *
     * @return JsonResponse
     */
    public function show(Person $person, ContributionService $contributionService): JsonResponse
    {
        return $this->showPendingDelete($person, $contributionService);
    }

    /**
     * Deletes the person once the delay passes, or at once for the owner.
     *
     * @param DeleteEntryRequest  $request
     * @param Person              $person
     * @param ContributionService $contributionService
     *
     * @return JsonResponse
     * @throws AuthorizationException
     */
    public function delete(DeleteEntryRequest $request, Person $person, ContributionService $contributionService): JsonResponse
    {
        return $this->deleteEntry($request, $person, $contributionService);
    }

    /**
     * Withdraws or rejects the delete waiting to apply to the person.
     *
     * @param Person              $person
     * @param ContributionService $contributionService
     *
     * @return JsonResponse
     * @throws AuthorizationException
     */
    public function cancel(Person $person, ContributionService $contributionService): JsonResponse
    {
        return $this->cancelEntryDelete($person, $contributionService);
    }

    /**
     * Applies the delete waiting for the owner.
     *
     * @param Person              $person
     * @param ContributionService $contributionService
     *
     * @return JsonResponse
     * @throws AuthorizationException
     */
    public function approve(Person $person, ContributionService $contributionService): JsonResponse
    {
        return $this->approveEntryDelete($person, $contributionService);
    }

    /**
     * Restores a deleted person.
     *
     * @param TitleDeletionRequest $request
     * @param Person               $person
     * @param ContributionService  $contributionService
     *
     * @return JsonResponse
     * @throws AuthorizationException
     */
    public function restore(TitleDeletionRequest $request, Person $person, ContributionService $contributionService): JsonResponse
    {
        return $this->restoreEntry($request, $person, $contributionService);
    }
}
