<?php

namespace App\Http\Controllers\API\v1;

use App\Helpers\JSONResult;
use App\Http\Controllers\Controller;
use App\Http\Requests\AuthorizationCodeRequest;
use App\Http\Resources\UserResource;
use App\Models\PersonalAccessToken;
use App\Models\User;
use App\Services\AuthorizationCodeService;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;

class AuthorizationController extends Controller
{
    /**
     * Signs a client in to the account approved on the website.
     *
     * @param AuthorizationCodeRequest $request
     * @param AuthorizationCodeService $authorizationCodeService
     *
     * @return JsonResponse
     * @throws AuthenticationException
     */
    public function token(AuthorizationCodeRequest $request, AuthorizationCodeService $authorizationCodeService): JsonResponse
    {
        $data = $request->validated();
        $clientID = $request->header('X-Client-ID') ?: parse_user_agent($request->userAgent())['bundle'];
        $userID = $authorizationCodeService->redeemCode($data['code'], $data['code_verifier'], $clientID);
        $user = $userID === null ? null : User::where('id', '=', $userID)
            ->withProfileEagerLoad()
            ->first();

        if ($user === null) {
            throw new AuthenticationException(__('Your verification session has expired. Please sign in again.'));
        }

        $newToken = $user->createToken($user->username . '’s ' . $data['device_model']);
        /** @var PersonalAccessToken $personalAccessToken */
        $personalAccessToken = $newToken->accessToken;

        $user->createSessionAttributes($personalAccessToken, [
            'platform' => $data['platform'],
            'platform_version' => $data['platform_version'],
            'device_vendor' => $data['device_vendor'],
            'device_model' => $data['device_model'],
        ], true);

        return JSONResult::success([
            'data' => [
                UserResource::make($user)->includingAccessToken($personalAccessToken),
            ],
            'authenticationToken' => $newToken->plainTextToken
        ]);
    }
}
