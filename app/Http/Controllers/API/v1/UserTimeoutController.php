<?php

namespace App\Http\Controllers\API\v1;

use App\Helpers\JSONResult;
use App\Http\Requests\Moderation\IssueTimeoutRequest;
use App\Http\Resources\TimeoutResource;
use App\Models\User;
use App\Services\TimeoutService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class UserTimeoutController
{
    /**
     * Issues a moderation timeout against the given user.
     *
     * @param IssueTimeoutRequest $request
     * @param User                $user
     *
     * @return JsonResponse
     */
    public function store(IssueTimeoutRequest $request, User $user): JsonResponse
    {
        $data = $request->validated();
        $issuer = $request->user();

        if ($issuer->id === $user->id) {
            throw new BadRequestHttpException('You cannot issue a timeout against yourself.');
        }

        if ($user->holdsUserRoles()) {
            throw new BadRequestHttpException('Staff accounts cannot be timed out from the API.');
        }

        $timeout = app(TimeoutService::class)->issue($user, $issuer, (int) $data['duration'], (int) $data['reason_key'], $data['note'] ?? null);

        return JSONResult::success([
            'data' => [
                TimeoutResource::make($timeout->load('appeal')),
            ],
        ]);
    }

    /**
     * Revokes the active timeout on the given user.
     *
     * @param Request $request
     * @param User    $user
     *
     * @return JsonResponse
     */
    public function destroy(Request $request, User $user): JsonResponse
    {
        $issuer = $request->user();

        $revoked = DB::transaction(function () use ($user, $issuer) {
            $activeTimeout = $user->timeouts()
                ->active()
                ->lockForUpdate()
                ->latest('id')
                ->first();

            if ($activeTimeout === null) {
                return false;
            }

            $activeTimeout->update([
                'revoked_at' => Carbon::now(),
                'revoked_by_id' => $issuer->id,
            ]);

            return true;
        });

        if (!$revoked) {
            throw new NotFoundHttpException('No active timeout was found for this user.');
        }

        return JSONResult::success();
    }

    /**
     * Returns the active timeout on the given user.
     *
     * @param Request $request
     * @param User    $user
     *
     * @return JsonResponse
     */
    public function show(Request $request, User $user): JsonResponse
    {
        $activeTimeout = $user->timeouts()->active()->with('appeal')->latest('id')->first();

        if ($activeTimeout === null) {
            throw new NotFoundHttpException('No active timeout was found for this user.');
        }

        return JSONResult::success([
            'data' => [
                TimeoutResource::make($activeTimeout),
            ],
        ]);
    }
}
