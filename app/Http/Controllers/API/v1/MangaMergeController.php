<?php

namespace App\Http\Controllers\API\v1;

use App\Http\Requests\MergeEntryRequest;
use App\Http\Requests\TitleDeletionRequest;
use App\Models\Manga;
use App\Services\TitleMergeService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;

class MangaMergeController extends EntryMergeController
{
    /**
     * Returns the merge waiting to apply to the manga.
     *
     * @param Manga             $manga
     * @param TitleMergeService $titleMergeService
     *
     * @return JsonResponse
     */
    public function show(Manga $manga, TitleMergeService $titleMergeService): JsonResponse
    {
        return $this->showPendingMerge($manga, $titleMergeService);
    }

    /**
     * Returns what merging the manga into the one that stays would do.
     *
     * @param MergeEntryRequest $request
     * @param Manga             $manga
     * @param TitleMergeService $titleMergeService
     *
     * @return JsonResponse
     */
    public function plan(MergeEntryRequest $request, Manga $manga, TitleMergeService $titleMergeService): JsonResponse
    {
        return $this->planEntryMerge($request, $manga, $titleMergeService);
    }

    /**
     * Merges the manga into the one that stays once the delay passes, or at once for the owner.
     *
     * @param MergeEntryRequest $request
     * @param Manga             $manga
     * @param TitleMergeService $titleMergeService
     *
     * @return JsonResponse
     * @throws AuthorizationException
     */
    public function merge(MergeEntryRequest $request, Manga $manga, TitleMergeService $titleMergeService): JsonResponse
    {
        return $this->mergeEntry($request, $manga, $titleMergeService);
    }

    /**
     * Withdraws or rejects the merge waiting to apply to the manga.
     *
     * @param Manga             $manga
     * @param TitleMergeService $titleMergeService
     *
     * @return JsonResponse
     * @throws AuthorizationException
     */
    public function cancel(Manga $manga, TitleMergeService $titleMergeService): JsonResponse
    {
        return $this->cancelEntryMerge($manga, $titleMergeService);
    }

    /**
     * Applies the merge waiting for the owner.
     *
     * @param Manga             $manga
     * @param TitleMergeService $titleMergeService
     *
     * @return JsonResponse
     * @throws AuthorizationException
     */
    public function approve(Manga $manga, TitleMergeService $titleMergeService): JsonResponse
    {
        return $this->approveEntryMerge($manga, $titleMergeService);
    }

    /**
     * Undoes the merge that took the manga away.
     *
     * @param TitleDeletionRequest $request
     * @param Manga                $manga
     * @param TitleMergeService    $titleMergeService
     *
     * @return JsonResponse
     * @throws AuthorizationException
     */
    public function undo(TitleDeletionRequest $request, Manga $manga, TitleMergeService $titleMergeService): JsonResponse
    {
        return $this->undoEntryMerge($request, $manga, $titleMergeService);
    }
}
