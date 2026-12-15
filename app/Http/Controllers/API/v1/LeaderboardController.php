<?php

namespace App\Http\Controllers\API\v1;

use App\Helpers\JSONResult;
use App\Http\Controllers\Controller;
use App\Http\Requests\GetPaginatedRequest;
use App\Http\Resources\UserResourceIdentity;
use App\Models\User;
use Illuminate\Http\JsonResponse;

class LeaderboardController extends Controller
{
    /**
     * Returns the users ranked by reputation.
     *
     * @param GetPaginatedRequest $request
     *
     * @return JsonResponse
     */
    public function reputation(GetPaginatedRequest $request): JsonResponse
    {
        $data = $request->validated();

        $users = User::rankedByReputation()
            ->cursorPaginate($data['limit'] ?? 25);

        $nextPageURL = str_replace($request->root(), '', $users->nextPageUrl() ?? '');

        return JSONResult::success([
            'data' => UserResourceIdentity::collection($users),
            'next' => empty($nextPageURL) ? null : $nextPageURL,
        ]);
    }
}
