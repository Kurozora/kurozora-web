<?php

namespace App\Http\Controllers\API\v1;

use App\Http\Requests\MergeEntryRequest;
use App\Http\Requests\TitleDeletionRequest;
use App\Models\Song;
use App\Services\TitleMergeService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;

class SongMergeController extends EntryMergeController
{
    /**
     * Returns the merge waiting to apply to the song.
     *
     * @param Song              $song
     * @param TitleMergeService $titleMergeService
     *
     * @return JsonResponse
     */
    public function show(Song $song, TitleMergeService $titleMergeService): JsonResponse
    {
        return $this->showPendingMerge($song, $titleMergeService);
    }

    /**
     * Returns what merging the song into the one that stays would do.
     *
     * @param MergeEntryRequest $request
     * @param Song              $song
     * @param TitleMergeService $titleMergeService
     *
     * @return JsonResponse
     */
    public function plan(MergeEntryRequest $request, Song $song, TitleMergeService $titleMergeService): JsonResponse
    {
        return $this->planEntryMerge($request, $song, $titleMergeService);
    }

    /**
     * Merges the song into the one that stays once the delay passes, or at once for the owner.
     *
     * @param MergeEntryRequest $request
     * @param Song              $song
     * @param TitleMergeService $titleMergeService
     *
     * @return JsonResponse
     * @throws AuthorizationException
     */
    public function merge(MergeEntryRequest $request, Song $song, TitleMergeService $titleMergeService): JsonResponse
    {
        return $this->mergeEntry($request, $song, $titleMergeService);
    }

    /**
     * Withdraws or rejects the merge waiting to apply to the song.
     *
     * @param Song              $song
     * @param TitleMergeService $titleMergeService
     *
     * @return JsonResponse
     * @throws AuthorizationException
     */
    public function cancel(Song $song, TitleMergeService $titleMergeService): JsonResponse
    {
        return $this->cancelEntryMerge($song, $titleMergeService);
    }

    /**
     * Applies the merge waiting for the owner.
     *
     * @param Song              $song
     * @param TitleMergeService $titleMergeService
     *
     * @return JsonResponse
     * @throws AuthorizationException
     */
    public function approve(Song $song, TitleMergeService $titleMergeService): JsonResponse
    {
        return $this->approveEntryMerge($song, $titleMergeService);
    }

    /**
     * Undoes the merge that took the song away.
     *
     * @param TitleDeletionRequest $request
     * @param Song                 $song
     * @param TitleMergeService    $titleMergeService
     *
     * @return JsonResponse
     * @throws AuthorizationException
     */
    public function undo(TitleDeletionRequest $request, Song $song, TitleMergeService $titleMergeService): JsonResponse
    {
        return $this->undoEntryMerge($request, $song, $titleMergeService);
    }
}
