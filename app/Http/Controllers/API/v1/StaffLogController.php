<?php

namespace App\Http\Controllers\API\v1;

use App\Helpers\JSONResult;
use App\Http\Controllers\Controller;
use App\Http\Requests\GetStaffLogRequest;
use App\Http\Resources\UserResourceBasic;
use App\Models\StaffAction;
use App\Services\StaffContentService;
use App\Services\StaffLogService;
use Illuminate\Http\JsonResponse;

class StaffLogController extends Controller
{
    /**
     * Returns the staff actions matching the filters, newest first.
     *
     * @param GetStaffLogRequest  $request
     * @param StaffLogService     $staffLogService
     * @param StaffContentService $staffContentService
     *
     * @return JsonResponse
     */
    public function index(GetStaffLogRequest $request, StaffLogService $staffLogService, StaffContentService $staffContentService): JsonResponse
    {
        $data = $request->validated();
        $actions = $staffLogService->actions((string) ($data['action'] ?? ''), (string) ($data['username'] ?? ''), fn ($query) => $query->withProfileEagerLoad(auth()->user()))
            ->simplePaginate($data['limit'] ?? 25)
            ->withQueryString();
        $nextPageURL = str_replace($request->root(), '', $actions->nextPageUrl() ?? '');

        return JSONResult::success([
            'data' => collect($actions->items())->map(function (StaffAction $staffAction) use ($staffLogService, $staffContentService) {
                $subject = $staffLogService->subject($staffAction);

                return [
                    'id' => (string) $staffAction->id,
                    'type' => 'staff-actions',
                    'attributes' => [
                        'action' => (string) $staffAction->action?->description,
                        'createdAt' => $staffAction->created_at?->timestamp,
                        'details' => $staffLogService->details($staffAction),
                        'subject' => [
                            'name' => $subject['name'],
                            'imageURL' => $staffContentService->realImageURL($subject['image']),
                            'imageShape' => $subject['imageShape'],
                            'isNSFW' => $subject['isNSFW'],
                            'kind' => $subject['kind'],
                            'id' => $subject['id'],
                            'contentKind' => $subject['contentKind'],
                            'exists' => $subject['exists'],
                        ],
                    ],
                    'relationships' => [
                        'users' => [
                            'data' => $staffAction->user === null ? [] : [UserResourceBasic::make($staffAction->user)],
                        ],
                    ],
                ];
            })->values(),
            'next' => empty($nextPageURL) ? null : $nextPageURL,
        ]);
    }

    /**
     * Returns the kinds of staff actions.
     *
     * @param StaffLogService $staffLogService
     *
     * @return JsonResponse
     */
    public function actions(StaffLogService $staffLogService): JsonResponse
    {
        return JSONResult::success([
            'data' => collect($staffLogService->actionNames())->map(fn (string $name, string $value) => [
                'id' => $value,
                'type' => 'staff-action-kinds',
                'attributes' => [
                    'name' => $name,
                ],
            ])->values(),
        ]);
    }
}
