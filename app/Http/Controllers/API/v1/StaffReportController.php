<?php

namespace App\Http\Controllers\API\v1;

use App\Helpers\JSONResult;
use App\Http\Controllers\Controller;
use App\Http\Requests\GetStaffReportsRequest;
use App\Http\Resources\ReportedItemResource;
use App\Models\Report;
use App\Services\ModerationService;
use App\Support\ModeratedItemCards;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;

class StaffReportController extends Controller
{
    /**
     * Returns the reported items, most recently reported first.
     *
     * @param GetStaffReportsRequest $request
     * @param ModerationService      $moderationService
     *
     * @return JsonResponse
     */
    public function index(GetStaffReportsRequest $request, ModerationService $moderationService): JsonResponse
    {
        $data = $request->validated();
        $isResolved = (bool) ($data['resolved'] ?? false);
        $reportableTypes = array_map(fn (string $kind) => ModerationService::reportableType($kind), array_keys(ModerationService::KINDS));
        $groups = $moderationService->reportGroups($isResolved)
            ->whereIn('reportable_type', $reportableTypes)
            ->cursorPaginate($data['limit'] ?? 25)
            ->withQueryString();
        $groupItems = collect($groups->items());
        $users = ['user' => fn ($query) => $query->withProfileEagerLoad(auth()->user())];
        $reports = $moderationService->reportsOf($groupItems, $isResolved)->load($users);
        $items = $moderationService->reportedItems($groupItems);
        $items->groupBy(fn (Model $item) => $item::class)->each(fn ($typeItems) => EloquentCollection::make($typeItems)->load($users));
        $cards = ModeratedItemCards::make($items);
        $nextPageURL = str_replace($request->root(), '', $groups->nextPageUrl() ?? '');

        return JSONResult::success([
            'data' => $groupItems->map(function (Report $group) use ($items, $cards, $reports) {
                $item = $items->first(fn (Model $item) => $item->getMorphClass() === $group->reportable_type && $item->getKey() === (int) $group->reportable_id);
                $groupReports = $reports
                    ->where('reportable_type', '=', $group->reportable_type)
                    ->where('reportable_id', '=', $group->reportable_id)
                    ->values();

                return new ReportedItemResource($group, $item, $item === null ? null : $cards[$item::class . ':' . $item->getKey()] ?? null, $groupReports);
            })->values(),
            'next' => empty($nextPageURL) ? null : $nextPageURL,
        ]);
    }

    /**
     * Keeps a reported item and closes its open reports.
     *
     * @param string            $kind
     * @param int               $item
     * @param ModerationService $moderationService
     *
     * @return JsonResponse
     */
    public function dismiss(string $kind, int $item, ModerationService $moderationService): JsonResponse
    {
        $moderationService->dismissReports(ModerationService::reportableType($kind), $item, auth()->user());

        return JSONResult::success();
    }

    /**
     * Deletes a reported item and closes its open reports.
     *
     * @param string            $kind
     * @param int               $item
     * @param ModerationService $moderationService
     *
     * @return JsonResponse
     */
    public function remove(string $kind, int $item, ModerationService $moderationService): JsonResponse
    {
        $moderationService->removeReported(ModerationService::reportableType($kind), $item, auth()->user());

        return JSONResult::success();
    }
}
