<?php

namespace App\Http\Controllers\API\v1;

use App\Helpers\JSONResult;
use App\Http\Controllers\Controller;
use App\Http\Requests\GetReconciliationRowsRequest;
use App\Http\Resources\UserResourceBasic;
use App\Models\ReconciliationRow;
use App\Models\ReconciliationRun;
use App\Models\ReconciliationUserImpact;
use App\Services\StaffReconciliationService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;

class StaffReconciliationController extends Controller
{
    /**
     * Returns the reconciliation runs, newest first.
     *
     * @param StaffReconciliationService $staffReconciliationService
     *
     * @return JsonResponse
     */
    public function runs(StaffReconciliationService $staffReconciliationService): JsonResponse
    {
        return JSONResult::success([
            'data' => $staffReconciliationService->runs()->map(fn (ReconciliationRun $run) => $this->runResource($run, false))->values(),
        ]);
    }

    /**
     * Returns a reconciliation run.
     *
     * @param ReconciliationRun $run
     *
     * @return JsonResponse
     */
    public function show(ReconciliationRun $run): JsonResponse
    {
        return JSONResult::success([
            'data' => [$this->runResource($run, true)],
        ]);
    }

    /**
     * Returns the people a run affects.
     *
     * @param ReconciliationRun          $run
     * @param StaffReconciliationService $staffReconciliationService
     *
     * @return JsonResponse
     */
    public function impacts(ReconciliationRun $run, StaffReconciliationService $staffReconciliationService): JsonResponse
    {
        $impacts = $staffReconciliationService->impacts($run);
        $users = $this->users($impacts->pluck('user_id'), $staffReconciliationService);

        return JSONResult::success([
            'data' => $impacts->map(fn (ReconciliationUserImpact $impact) => $this->impactResource($impact, $users))->values(),
        ]);
    }

    /**
     * Returns a run's purchases and notifications with a status.
     *
     * @param GetReconciliationRowsRequest $request
     * @param ReconciliationRun            $run
     * @param StaffReconciliationService   $staffReconciliationService
     *
     * @return JsonResponse
     */
    public function rows(GetReconciliationRowsRequest $request, ReconciliationRun $run, StaffReconciliationService $staffReconciliationService): JsonResponse
    {
        $data = $request->validated();
        $rows = $staffReconciliationService->rows($run, $data['status'])
            ->simplePaginate($data['limit'] ?? 25)
            ->withQueryString();
        $users = $this->users(collect($rows->items())->pluck('user_id'), $staffReconciliationService);
        $productNames = $staffReconciliationService->productNames();
        $nextPageURL = str_replace($request->root(), '', $rows->nextPageUrl() ?? '');

        return JSONResult::success([
            'data' => collect($rows->items())->map(function (ReconciliationRow $row) use ($users, $productNames) {
                $productID = $row->product_id ?? ($row->payload['productId'] ?? null);
                $purchaseDate = $row->payload['purchaseDate'] ?? null;
                $user = $users[$row->user_id] ?? null;

                return [
                    'id' => (string) $row->id,
                    'type' => 'reconciliation-rows',
                    'attributes' => [
                        'productName' => $productID === null ? null : ($productNames[$productID] ?? $productID),
                        'purchasedAt' => is_numeric($purchaseDate) ? Carbon::createFromTimestampMs($purchaseDate)->timestamp : null,
                        'isPurchaseHistory' => $row->source === ReconciliationRow::SOURCE_HISTORY,
                        'reference' => $row->transaction_id ?? $row->notification_uuid,
                    ],
                    'relationships' => [
                        'users' => ['data' => $user === null ? [] : [UserResourceBasic::make($user)]],
                    ],
                ];
            })->values(),
            'next' => empty($nextPageURL) ? null : $nextPageURL,
        ]);
    }

    /**
     * Adds a person's missing purchases from Apple.
     *
     * @param ReconciliationUserImpact   $impact
     * @param StaffReconciliationService $staffReconciliationService
     *
     * @return JsonResponse
     */
    public function apply(ReconciliationUserImpact $impact, StaffReconciliationService $staffReconciliationService): JsonResponse
    {
        $impact = $staffReconciliationService->apply($impact->id, auth()->user());
        $users = $this->users([$impact->user_id], $staffReconciliationService);

        return JSONResult::success([
            'data' => [$this->impactResource($impact, $users)],
        ]);
    }

    /**
     * The accounts with the given UUIDs, ready for the user resource.
     *
     * @param iterable                   $uuids
     * @param StaffReconciliationService $staffReconciliationService
     *
     * @return Collection
     */
    private function users(iterable $uuids, StaffReconciliationService $staffReconciliationService): Collection
    {
        return $staffReconciliationService->usersByUUID($uuids, fn ($query) => $query->withProfileEagerLoad(auth()->user()));
    }

    /**
     * A run as a resource.
     *
     * @param ReconciliationRun $run
     * @param bool              $includesCounts
     *
     * @return array
     */
    private function runResource(ReconciliationRun $run, bool $includesCounts): array
    {
        return [
            'id' => (string) $run->id,
            'type' => 'reconciliation-runs',
            'attributes' => [
                'source' => (string) $run->source,
                'environment' => $run->environment,
                'startedAt' => $run->started_at?->timestamp,
                'completedAt' => $run->completed_at?->timestamp,
                ...($includesCounts ? [
                    'since' => $run->since?->timestamp,
                    'until' => $run->until?->timestamp,
                    'usersTotal' => (int) $run->users_total,
                    'usersWithPurchases' => (int) $run->users_with_anchors,
                    'usersFailed' => (int) $run->users_errored,
                    'appleTransactions' => (int) $run->apple_transactions,
                    'localPresent' => (int) $run->local_present,
                    'localOrphan' => (int) $run->local_orphan,
                    'localMissing' => (int) $run->local_missing,
                    'notificationsTotal' => (int) $run->notifications_total,
                    'notificationsPresent' => (int) $run->notifications_present,
                    'notificationsMissing' => (int) $run->notifications_missing,
                    'apiCalls' => (int) $run->api_calls,
                    'apiRetries' => (int) $run->api_retries,
                    'rateLimitHits' => (int) $run->rate_limit_hits,
                ] : []),
            ],
        ];
    }

    /**
     * A person a run affects as a resource.
     *
     * @param ReconciliationUserImpact $impact
     * @param Collection               $users
     *
     * @return array
     */
    private function impactResource(ReconciliationUserImpact $impact, Collection $users): array
    {
        $user = $users[$impact->user_id] ?? null;

        return [
            'id' => (string) $impact->id,
            'type' => 'reconciliation-impacts',
            'attributes' => [
                'missingTransactions' => (int) $impact->missing_transactions,
                'beforePro' => (bool) $impact->before_pro,
                'beforePlus' => (bool) $impact->before_plus,
                'afterPro' => (bool) $impact->after_pro,
                'afterPlus' => (bool) $impact->after_plus,
                'appliedAt' => $impact->applied_at?->timestamp,
                'appliedCount' => (int) $impact->applied_count,
                'appliedError' => $impact->applied_error,
            ],
            'relationships' => [
                'users' => ['data' => $user === null ? [] : [UserResourceBasic::make($user)]],
            ],
        ];
    }
}
