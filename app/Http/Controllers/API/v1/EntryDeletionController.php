<?php

namespace App\Http\Controllers\API\v1;

use App\Helpers\JSONResult;
use App\Http\Controllers\Controller;
use App\Http\Requests\DeleteEntryRequest;
use App\Http\Requests\TitleDeletionRequest;
use App\Http\Resources\ContributionResource;
use App\Models\Contribution;
use App\Services\ContributionService;
use App\Support\ContributionFormatter;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

abstract class EntryDeletionController extends Controller
{
    /**
     * Returns the delete waiting to apply to the entry.
     *
     * @param Model               $entry
     * @param ContributionService $contributionService
     *
     * @return JsonResponse
     */
    protected function showPendingDelete(Model $entry, ContributionService $contributionService): JsonResponse
    {
        $contribution = $contributionService->pendingDelete($entry)?->load([...Contribution::authorEagerLoads(), 'fieldChanges', 'titleDuplicates']);

        return JSONResult::success([
            'data' => $contribution === null ? [] : [$this->resource($contribution)],
        ]);
    }

    /**
     * Schedules the entry's delete, or deletes it at once when the owner asks.
     *
     * @param DeleteEntryRequest  $request
     * @param Model               $entry
     * @param ContributionService $contributionService
     *
     * @return JsonResponse
     * @throws AuthorizationException
     */
    protected function deleteEntry(DeleteEntryRequest $request, Model $entry, ContributionService $contributionService): JsonResponse
    {
        $data = $request->validated();
        $keeperIDs = array_map('intval', $data['duplicate_of'] ?? []);
        $keepers = $entry->newQueryWithoutScopes()->whereKey($keeperIDs)->get()->keyBy(fn (Model $keeper) => $keeper->getKey());
        $contribution = $contributionService->scheduleDelete($entry, auth()->user(), trim($data['note']), array_values(array_filter(array_map(fn (int $keeperID) => $keepers->get($keeperID), $keeperIDs))));

        return JSONResult::success([
            'data' => [$this->resource($contribution->load([...Contribution::authorEagerLoads(), 'fieldChanges', 'titleDuplicates']))],
        ]);
    }

    /**
     * Withdraws the entry's waiting delete, or rejects it as the owner.
     *
     * @param Model               $entry
     * @param ContributionService $contributionService
     *
     * @return JsonResponse
     * @throws AuthorizationException
     */
    protected function cancelEntryDelete(Model $entry, ContributionService $contributionService): JsonResponse
    {
        $contributionService->cancelDelete($this->pendingDelete($entry, $contributionService), auth()->user());

        return JSONResult::success();
    }

    /**
     * Applies the entry's waiting delete as the owner.
     *
     * @param Model               $entry
     * @param ContributionService $contributionService
     *
     * @return JsonResponse
     * @throws AuthorizationException
     */
    protected function approveEntryDelete(Model $entry, ContributionService $contributionService): JsonResponse
    {
        $contributionService->approveDelete($this->pendingDelete($entry, $contributionService), auth()->user());

        return JSONResult::success();
    }

    /**
     * Restores the deleted entry.
     *
     * @param TitleDeletionRequest $request
     * @param Model                $entry
     * @param ContributionService  $contributionService
     *
     * @return JsonResponse
     * @throws AuthorizationException
     */
    protected function restoreEntry(TitleDeletionRequest $request, Model $entry, ContributionService $contributionService): JsonResponse
    {
        $contribution = $contributionService->restoreEntity($entry, auth()->user(), trim($request->validated('note')));

        return JSONResult::success([
            'data' => [$this->resource($contribution->load([...Contribution::authorEagerLoads(), 'fieldChanges']))],
        ]);
    }

    /**
     * The entry's waiting delete.
     *
     * @param Model               $entry
     * @param ContributionService $contributionService
     *
     * @return Contribution
     */
    private function pendingDelete(Model $entry, ContributionService $contributionService): Contribution
    {
        return $contributionService->pendingDelete($entry)
            ?? throw new NotFoundHttpException(__('This isn’t waiting to be deleted.'));
    }

    /**
     * The contribution as an API resource.
     *
     * @param Contribution $contribution
     *
     * @return ContributionResource
     */
    private function resource(Contribution $contribution): ContributionResource
    {
        return new ContributionResource($contribution, new ContributionFormatter(collect([$contribution])));
    }
}
