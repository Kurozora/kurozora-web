<?php

namespace App\Http\Controllers\API\v1;

use App\Http\Requests\MergeEntryRequest;
use App\Http\Requests\TitleDeletionRequest;
use App\Models\Character;
use App\Services\TitleMergeService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;

class CharacterMergeController extends EntryMergeController
{
    /**
     * Returns the merge waiting to apply to the character.
     *
     * @param Character         $character
     * @param TitleMergeService $titleMergeService
     *
     * @return JsonResponse
     */
    public function show(Character $character, TitleMergeService $titleMergeService): JsonResponse
    {
        return $this->showPendingMerge($character, $titleMergeService);
    }

    /**
     * Returns what merging the character into the one that stays would do.
     *
     * @param MergeEntryRequest $request
     * @param Character         $character
     * @param TitleMergeService $titleMergeService
     *
     * @return JsonResponse
     */
    public function plan(MergeEntryRequest $request, Character $character, TitleMergeService $titleMergeService): JsonResponse
    {
        return $this->planEntryMerge($request, $character, $titleMergeService);
    }

    /**
     * Merges the character into the one that stays once the delay passes, or at once for the owner.
     *
     * @param MergeEntryRequest $request
     * @param Character         $character
     * @param TitleMergeService $titleMergeService
     *
     * @return JsonResponse
     * @throws AuthorizationException
     */
    public function merge(MergeEntryRequest $request, Character $character, TitleMergeService $titleMergeService): JsonResponse
    {
        return $this->mergeEntry($request, $character, $titleMergeService);
    }

    /**
     * Withdraws or rejects the merge waiting to apply to the character.
     *
     * @param Character         $character
     * @param TitleMergeService $titleMergeService
     *
     * @return JsonResponse
     * @throws AuthorizationException
     */
    public function cancel(Character $character, TitleMergeService $titleMergeService): JsonResponse
    {
        return $this->cancelEntryMerge($character, $titleMergeService);
    }

    /**
     * Applies the merge waiting for the owner.
     *
     * @param Character         $character
     * @param TitleMergeService $titleMergeService
     *
     * @return JsonResponse
     * @throws AuthorizationException
     */
    public function approve(Character $character, TitleMergeService $titleMergeService): JsonResponse
    {
        return $this->approveEntryMerge($character, $titleMergeService);
    }

    /**
     * Undoes the merge that took the character away.
     *
     * @param TitleDeletionRequest $request
     * @param Character            $character
     * @param TitleMergeService    $titleMergeService
     *
     * @return JsonResponse
     * @throws AuthorizationException
     */
    public function undo(TitleDeletionRequest $request, Character $character, TitleMergeService $titleMergeService): JsonResponse
    {
        return $this->undoEntryMerge($request, $character, $titleMergeService);
    }
}
