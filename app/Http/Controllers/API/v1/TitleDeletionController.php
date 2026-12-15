<?php

namespace App\Http\Controllers\API\v1;

use App\Enums\ContributionKind;
use App\Enums\ContributionStatus;
use App\Helpers\JSONResult;
use App\Http\Controllers\Controller;
use App\Http\Requests\DeleteTitleRequest;
use App\Http\Requests\GetPaginatedRequest;
use App\Http\Requests\TitleDeletionRequest;
use App\Http\Resources\ContributionResource;
use App\Models\Anime;
use App\Models\Contribution;
use App\Services\ContributionService;
use App\Support\ContributionFormatter;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class TitleDeletionController extends Controller
{
    /**
     * Returns the delete waiting to apply to the anime.
     *
     * @param Anime               $anime
     * @param ContributionService $contributionService
     *
     * @return JsonResponse
     */
    public function show(Anime $anime, ContributionService $contributionService): JsonResponse
    {
        $contribution = $contributionService->pendingDelete($anime)?->load(['user.media', 'fieldChanges', 'titleDuplicates']);

        return JSONResult::success([
            'data' => $contribution === null ? [] : [$this->resource($contribution)],
        ]);
    }

    /**
     * Schedules the anime's delete, or deletes it at once when the owner asks.
     *
     * @param DeleteTitleRequest  $request
     * @param Anime               $anime
     * @param ContributionService $contributionService
     *
     * @return JsonResponse
     * @throws AuthorizationException
     */
    public function delete(DeleteTitleRequest $request, Anime $anime, ContributionService $contributionService): JsonResponse
    {
        $data = $request->validated();
        $keeperIDs = $data['duplicate_of'] ?? [];
        $keepers = Anime::whereKey($keeperIDs)->get()->keyBy('id');
        $contribution = $contributionService->scheduleDelete($anime, auth()->user(), trim($data['note']), array_values(array_filter(array_map(fn ($keeperID) => $keepers->get((int) $keeperID), $keeperIDs))));

        return JSONResult::success([
            'data' => [$this->resource($contribution->load(['user.media', 'fieldChanges', 'titleDuplicates']))],
        ]);
    }

    /**
     * Withdraws the anime's waiting delete, or rejects it as the owner.
     *
     * @param Anime               $anime
     * @param ContributionService $contributionService
     *
     * @return JsonResponse
     * @throws AuthorizationException
     */
    public function cancel(Anime $anime, ContributionService $contributionService): JsonResponse
    {
        $contributionService->cancelDelete($this->pendingDelete($anime, $contributionService), auth()->user());

        return JSONResult::success();
    }

    /**
     * Applies the anime's delete that waits for the owner.
     *
     * @param Anime               $anime
     * @param ContributionService $contributionService
     *
     * @return JsonResponse
     * @throws AuthorizationException
     */
    public function approve(Anime $anime, ContributionService $contributionService): JsonResponse
    {
        $contributionService->approveDelete($this->pendingDelete($anime, $contributionService), auth()->user());

        return JSONResult::success();
    }

    /**
     * Restores the deleted anime.
     *
     * @param TitleDeletionRequest $request
     * @param Anime                $anime
     * @param ContributionService  $contributionService
     *
     * @return JsonResponse
     * @throws AuthorizationException
     */
    public function restore(TitleDeletionRequest $request, Anime $anime, ContributionService $contributionService): JsonResponse
    {
        $contribution = $contributionService->restoreEntity($anime, auth()->user(), trim($request->validated('note')));

        return JSONResult::success([
            'data' => [$this->resource($contribution->load(['user.media', 'fieldChanges']))],
        ]);
    }

    /**
     * Returns the waiting deletes and the deletes of titles still deleted.
     *
     * @param GetPaginatedRequest $request
     *
     * @return JsonResponse
     */
    public function index(GetPaginatedRequest $request): JsonResponse
    {
        $data = $request->validated();
        $morphClass = (new Anime)->getMorphClass();

        $contributions = Contribution::where('model_type', '=', $morphClass)
            ->whereIn('kind', [ContributionKind::Delete, ContributionKind::Merge])
            ->where(fn ($query) => $query->where('status', '=', ContributionStatus::Pending)
                ->orWhere(fn ($query) => $query->where('status', '=', ContributionStatus::Applied)
                    ->whereIn('model_id', Anime::withoutGlobalScopes()->whereNotNull('deleted_at')->select('id'))))
            ->with(['user.media', 'fieldChanges', 'titleMerge', 'titleDuplicates', 'model' => fn ($query) => $query->withoutGlobalScopes()])
            ->orderBy('status')
            ->orderByDesc('id')
            ->cursorPaginate($data['limit'] ?? 25);
        $nextPageURL = str_replace($request->root(), '', $contributions->nextPageUrl() ?? '');
        $formatter = new ContributionFormatter($contributions->getCollection());

        return JSONResult::success([
            'data' => $contributions->getCollection()
                ->map(fn (Contribution $contribution) => new ContributionResource($contribution, $formatter))
                ->values(),
            'next' => empty($nextPageURL) ? null : $nextPageURL,
        ]);
    }

    /**
     * The anime's waiting delete.
     *
     * @param Anime               $anime
     * @param ContributionService $contributionService
     *
     * @return Contribution
     */
    private function pendingDelete(Anime $anime, ContributionService $contributionService): Contribution
    {
        return $contributionService->pendingDelete($anime)
            ?? throw new NotFoundHttpException(__('This title isn’t waiting to be deleted.'));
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
