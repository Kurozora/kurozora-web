<?php

namespace App\Http\Controllers\API\v1;

use App\Helpers\JSONResult;
use App\Http\Requests\Moderation\IssueTimeoutRequest;
use App\Http\Resources\TimeoutResource;
use App\Models\User;
use App\Services\TimeoutService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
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
        $revoked = app(TimeoutService::class)->revoke($user, $request->user());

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
