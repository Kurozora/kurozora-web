<?php

namespace App\Http\Controllers\API\v1;

use App\Helpers\JSONResult;
use App\Http\Controllers\Controller;
use App\Http\Requests\ConfirmIdentityRequest;
use App\Http\Requests\ConnectDiscordRequest;
use App\Services\DiscordService;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

class MeDiscordController extends Controller
{
    /**
     * Returns the Discord page where the authenticated user allows the connection.
     *
     * @param ConfirmIdentityRequest $request
     * @param DiscordService         $discordService
     *
     * @return JsonResponse
     */
    public function authorization(ConfirmIdentityRequest $request, DiscordService $discordService): JsonResponse
    {
        return JSONResult::success([
            'data' => [
                [
                    'type' => 'discord-authorization',
                    'href' => route('api.me.discord.authorization', [], false),
                    'attributes' => [
                        'url' => $discordService->appAuthorizationURL(auth()->user()),
                    ],
                ]
            ]
        ]);
    }

    /**
     * Connects the authorized Discord account to the authenticated user.
     *
     * @param ConnectDiscordRequest $request
     * @param DiscordService        $discordService
     *
     * @return JsonResponse
     * @throws ValidationException
     */
    public function store(ConnectDiscordRequest $request, DiscordService $discordService): JsonResponse
    {
        $discordService->connectFromApp(auth()->user(), $request->validated('state'));

        return JSONResult::success();
    }

    /**
     * Disconnects the authenticated user's Discord account.
     *
     * @param ConfirmIdentityRequest $request
     * @param DiscordService         $discordService
     *
     * @return JsonResponse
     */
    public function delete(ConfirmIdentityRequest $request, DiscordService $discordService): JsonResponse
    {
        $discordService->disconnect(auth()->user());

        return JSONResult::success();
    }
}
