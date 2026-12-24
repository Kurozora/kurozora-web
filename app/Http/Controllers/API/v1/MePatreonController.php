<?php

namespace App\Http\Controllers\API\v1;

use App\Helpers\JSONResult;
use App\Http\Controllers\Controller;
use App\Http\Requests\ConfirmIdentityRequest;
use App\Http\Requests\ConnectPatreonRequest;
use App\Services\PatreonService;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

class MePatreonController extends Controller
{
    /**
     * Returns the Patreon page where the authenticated user allows the connection.
     *
     * @param ConfirmIdentityRequest $request
     * @param PatreonService         $patreonService
     *
     * @return JsonResponse
     */
    public function authorization(ConfirmIdentityRequest $request, PatreonService $patreonService): JsonResponse
    {
        return JSONResult::success([
            'data' => [
                [
                    'type' => 'patreon-authorization',
                    'href' => route('api.me.patreon.authorization', [], false),
                    'attributes' => [
                        'url' => $patreonService->appAuthorizationURL(auth()->user()),
                    ],
                ]
            ]
        ]);
    }

    /**
     * Connects the authorized Patreon account to the authenticated user.
     *
     * @param ConnectPatreonRequest $request
     * @param PatreonService        $patreonService
     *
     * @return JsonResponse
     * @throws ValidationException
     */
    public function store(ConnectPatreonRequest $request, PatreonService $patreonService): JsonResponse
    {
        $patreonService->connectFromApp(auth()->user(), $request->validated('state'));

        return JSONResult::success();
    }

    /**
     * Disconnects the authenticated user's Patreon account.
     *
     * @param ConfirmIdentityRequest $request
     * @param PatreonService         $patreonService
     *
     * @return JsonResponse
     */
    public function delete(ConfirmIdentityRequest $request, PatreonService $patreonService): JsonResponse
    {
        $patreonService->disconnect(auth()->user());

        return JSONResult::success();
    }
}
