<?php

namespace App\Http\Controllers\API\v1;

use App\Http\Requests\MergeEntryRequest;
use App\Http\Requests\TitleDeletionRequest;
use App\Models\Person;
use App\Services\TitleMergeService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;

class PersonMergeController extends EntryMergeController
{
    /**
     * Returns the merge waiting to apply to the person.
     *
     * @param Person            $person
     * @param TitleMergeService $titleMergeService
     *
     * @return JsonResponse
     */
    public function show(Person $person, TitleMergeService $titleMergeService): JsonResponse
    {
        return $this->showPendingMerge($person, $titleMergeService);
    }

    /**
     * Returns what merging the person into the one that stays would do.
     *
     * @param MergeEntryRequest $request
     * @param Person            $person
     * @param TitleMergeService $titleMergeService
     *
     * @return JsonResponse
     */
    public function plan(MergeEntryRequest $request, Person $person, TitleMergeService $titleMergeService): JsonResponse
    {
        return $this->planEntryMerge($request, $person, $titleMergeService);
    }

    /**
     * Merges the person into the one that stays once the delay passes, or at once for the owner.
     *
     * @param MergeEntryRequest $request
     * @param Person            $person
     * @param TitleMergeService $titleMergeService
     *
     * @return JsonResponse
     * @throws AuthorizationException
     */
    public function merge(MergeEntryRequest $request, Person $person, TitleMergeService $titleMergeService): JsonResponse
    {
        return $this->mergeEntry($request, $person, $titleMergeService);
    }

    /**
     * Withdraws or rejects the merge waiting to apply to the person.
     *
     * @param Person            $person
     * @param TitleMergeService $titleMergeService
     *
     * @return JsonResponse
     * @throws AuthorizationException
     */
    public function cancel(Person $person, TitleMergeService $titleMergeService): JsonResponse
    {
        return $this->cancelEntryMerge($person, $titleMergeService);
    }

    /**
     * Applies the merge waiting for the owner.
     *
     * @param Person            $person
     * @param TitleMergeService $titleMergeService
     *
     * @return JsonResponse
     * @throws AuthorizationException
     */
    public function approve(Person $person, TitleMergeService $titleMergeService): JsonResponse
    {
        return $this->approveEntryMerge($person, $titleMergeService);
    }

    /**
     * Undoes the merge that took the person away.
     *
     * @param TitleDeletionRequest $request
     * @param Person               $person
     * @param TitleMergeService    $titleMergeService
     *
     * @return JsonResponse
     * @throws AuthorizationException
     */
    public function undo(TitleDeletionRequest $request, Person $person, TitleMergeService $titleMergeService): JsonResponse
    {
        return $this->undoEntryMerge($request, $person, $titleMergeService);
    }
}
