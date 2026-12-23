<?php

namespace App\Http\Controllers\API\v1;

use App\Helpers\JSONResult;
use App\Http\Controllers\Controller;
use App\Http\Requests\AnswerTimeoutAppealRequest;
use App\Http\Requests\GetStaffAppealsRequest;
use App\Http\Resources\TimeoutAppealResource;
use App\Models\TimeoutAppeal;
use App\Services\TimeoutAppealService;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

class StaffAppealController extends Controller
{
    /**
     * Returns the waiting or answered timeout appeals, newest first.
     *
     * @param GetStaffAppealsRequest $request
     * @param TimeoutAppealService   $timeoutAppealService
     *
     * @return JsonResponse
     */
    public function index(GetStaffAppealsRequest $request, TimeoutAppealService $timeoutAppealService): JsonResponse
    {
        $data = $request->validated();
        $isAnswered = (bool) ($data['answered'] ?? false);
        $appeals = $timeoutAppealService->appeals($isAnswered)
            ->with([
                'respondedBy:id,username',
                'timeout' => fn ($query) => $query->with([
                    'user' => fn ($query) => $query->withProfileEagerLoad(auth()->user()),
                    'issuedBy:id,username',
                ]),
            ])
            ->cursorPaginate($data['limit'] ?? 25)
            ->withQueryString();
        $nextPageURL = str_replace($request->root(), '', $appeals->nextPageUrl() ?? '');

        return JSONResult::success([
            'data' => collect($appeals->items())->map(fn (TimeoutAppeal $appeal) => TimeoutAppealResource::make($appeal)->includingStaffDetails()),
            'next' => empty($nextPageURL) ? null : $nextPageURL,
            'total' => $isAnswered ? null : $timeoutAppealService->waitingCount(),
        ]);
    }

    /**
     * Replies to a waiting appeal and keeps or ends its timeout.
     *
     * @param AnswerTimeoutAppealRequest $request
     * @param int                        $appeal
     * @param TimeoutAppealService       $timeoutAppealService
     *
     * @return JsonResponse
     * @throws ValidationException
     */
    public function answer(AnswerTimeoutAppealRequest $request, int $appeal, TimeoutAppealService $timeoutAppealService): JsonResponse
    {
        $data = $request->validated();
        $timeoutAppealService->answer($appeal, trim($data['response']), (bool) $data['endsTimeout'], auth()->user());

        return JSONResult::success();
    }

    /**
     * Deletes an answered appeal.
     *
     * @param int                  $appeal
     * @param TimeoutAppealService $timeoutAppealService
     *
     * @return JsonResponse
     */
    public function destroy(int $appeal, TimeoutAppealService $timeoutAppealService): JsonResponse
    {
        $timeoutAppealService->delete($appeal, auth()->user());

        return JSONResult::success();
    }
}
