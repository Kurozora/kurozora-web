<?php

namespace App\Http\Controllers\API\v1;

use App\Helpers\JSONResult;
use App\Http\Controllers\Controller;
use App\Http\Requests\FreezeUserRequest;
use App\Http\Requests\GetPaginatedRequest;
use App\Http\Requests\RollbackPreviewRequest;
use App\Http\Requests\RollbackUserRequest;
use App\Http\Resources\ContributionResource;
use App\Models\Contribution;
use App\Models\User;
use App\Services\ContributionService;
use App\Services\StaffAccountService;
use App\Support\ContributionFormatter;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;

class StaffContributorController extends Controller
{
    /**
     * Returns the user's contributions with the status of each change, newest first.
     *
     * @param GetPaginatedRequest $request
     * @param User                $user
     *
     * @return JsonResponse
     */
    public function contributions(GetPaginatedRequest $request, User $user): JsonResponse
    {
        $data = $request->validated();

        $contributions = Contribution::where('user_id', '=', $user->id)
            ->whereNull('import_run_id')
            ->with([...Contribution::authorEagerLoads(), 'importRun', 'fieldChanges'])
            ->orderByDesc('id')
            ->cursorPaginate($data['limit'] ?? 25);

        foreach ($contributions as $contribution) {
            $contribution->fieldChanges->each->setRelation('contribution', $contribution);
        }

        $nextPageURL = str_replace($request->root(), '', $contributions->nextPageUrl() ?? '');
        $formatter = ContributionFormatter::forContributions($contributions->getCollection());

        return JSONResult::success([
            'data' => $contributions->getCollection()
                ->map(fn (Contribution $contribution) => new ContributionResource($contribution, $formatter))
                ->values(),
            'next' => empty($nextPageURL) ? null : $nextPageURL,
        ]);
    }

    /**
     * Reverts the user's applied changes since the time and withdraws their pending ones.
     *
     * @param RollbackUserRequest $request
     * @param User                $user
     * @param ContributionService $contributionService
     *
     * @return JsonResponse
     * @throws AuthorizationException
     */
    public function rollback(RollbackUserRequest $request, User $user, ContributionService $contributionService): JsonResponse
    {
        $data = $request->validated();
        $skippedChanges = $contributionService->rollbackUser($user, Carbon::createFromTimestamp($data['since']), auth()->user(), trim($data['note']));

        return JSONResult::success([
            'data' => [
                'skippedChanges' => app(StaffAccountService::class)->describeSkippedChanges($skippedChanges),
            ],
        ]);
    }

    /**
     * Rolls the user back and puts them in a timeout.
     *
     * @param FreezeUserRequest   $request
     * @param User                $user
     * @param ContributionService $contributionService
     *
     * @return JsonResponse
     * @throws AuthorizationException
     */
    public function freeze(FreezeUserRequest $request, User $user, ContributionService $contributionService): JsonResponse
    {
        $data = $request->validated();
        $skippedChanges = $contributionService->freezeUser($user, Carbon::createFromTimestamp($data['since']), auth()->user(), trim($data['note']), (int) $data['duration'], (int) $data['reason_key']);

        return JSONResult::success([
            'data' => [
                'skippedChanges' => app(StaffAccountService::class)->describeSkippedChanges($skippedChanges),
            ],
        ]);
    }

    /**
     * Returns how many changes a rollback from the time would revert and withdraw.
     *
     * @param RollbackPreviewRequest $request
     * @param User                   $user
     * @param StaffAccountService    $staffAccountService
     *
     * @return JsonResponse
     */
    public function rollbackPreview(RollbackPreviewRequest $request, User $user, StaffAccountService $staffAccountService): JsonResponse
    {
        return JSONResult::success([
            'data' => $staffAccountService->rollbackCounts($user, Carbon::createFromTimestamp($request->validated('since'))),
        ]);
    }

    /**
     * Sends the user back to the Newcomer tier.
     *
     * @param User                $user
     * @param ContributionService $contributionService
     *
     * @return JsonResponse
     * @throws AuthorizationException
     */
    public function resetTier(User $user, ContributionService $contributionService): JsonResponse
    {
        $contributionService->resetContributorTier($user, auth()->user());

        return JSONResult::success();
    }
}
