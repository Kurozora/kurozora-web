<?php

namespace App\Http\Controllers\API\v1;

use App\Actions\Web\Auth\ConfirmTwoFactorAuthentication;
use App\Actions\Web\Auth\DisableTwoFactorAuthentication;
use App\Actions\Web\Auth\EnableTwoFactorAuthentication;
use App\Actions\Web\Auth\GenerateNewRecoveryCodes;
use App\Helpers\JSONResult;
use App\Http\Controllers\Controller;
use App\Http\Requests\ConfirmIdentityRequest;
use App\Http\Requests\ConfirmTwoFactorAuthenticationRequest;
use App\Http\Resources\TwoFactorAuthenticationResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

class MeTwoFactorAuthenticationController extends Controller
{
    /**
     * Starts setting up two-factor authentication and returns the setup key.
     *
     * @param ConfirmIdentityRequest        $request
     * @param EnableTwoFactorAuthentication $enable
     *
     * @return JsonResponse
     * @throws ValidationException
     */
    public function enable(ConfirmIdentityRequest $request, EnableTwoFactorAuthentication $enable): JsonResponse
    {
        $user = auth()->user();

        if ($user->hasEnabledTwoFactorAuthentication()) {
            throw ValidationException::withMessages([
                'code' => __('Two-factor authentication is already enabled.'),
            ]);
        }

        $enable($user, true);

        return JSONResult::success([
            'data' => [
                TwoFactorAuthenticationResource::make($user)
                    ->includingSetupKey()
            ]
        ]);
    }

    /**
     * Finishes setting up two-factor authentication and returns the recovery codes.
     *
     * @param ConfirmTwoFactorAuthenticationRequest $request
     * @param ConfirmTwoFactorAuthentication        $confirm
     *
     * @return JsonResponse
     */
    public function confirm(ConfirmTwoFactorAuthenticationRequest $request, ConfirmTwoFactorAuthentication $confirm): JsonResponse
    {
        $user = auth()->user();

        $confirm($user, $request->validated('code'));

        return JSONResult::success([
            'data' => [
                TwoFactorAuthenticationResource::make($user)
                    ->includingRecoveryCodes()
            ]
        ]);
    }

    /**
     * Returns the recovery codes.
     *
     * @param ConfirmIdentityRequest $request
     *
     * @return JsonResponse
     * @throws ValidationException
     */
    public function recoveryCodes(ConfirmIdentityRequest $request): JsonResponse
    {
        $user = auth()->user();

        $this->ensureTwoFactorAuthenticationIsEnabled($user);

        return JSONResult::success([
            'data' => [
                TwoFactorAuthenticationResource::make($user)
                    ->includingRecoveryCodes()
            ]
        ]);
    }

    /**
     * Replaces the recovery codes and returns the new ones.
     *
     * @param ConfirmIdentityRequest   $request
     * @param GenerateNewRecoveryCodes $generate
     *
     * @return JsonResponse
     * @throws ValidationException
     */
    public function regenerateRecoveryCodes(ConfirmIdentityRequest $request, GenerateNewRecoveryCodes $generate): JsonResponse
    {
        $user = auth()->user();

        $this->ensureTwoFactorAuthenticationIsEnabled($user);

        $generate($user);

        return JSONResult::success([
            'data' => [
                TwoFactorAuthenticationResource::make($user)
                    ->includingRecoveryCodes()
            ]
        ]);
    }

    /**
     * Turns off two-factor authentication.
     *
     * @param ConfirmIdentityRequest         $request
     * @param DisableTwoFactorAuthentication $disable
     *
     * @return JsonResponse
     */
    public function disable(ConfirmIdentityRequest $request, DisableTwoFactorAuthentication $disable): JsonResponse
    {
        $disable(auth()->user());

        return JSONResult::success();
    }

    /**
     * Ensures the given user has two-factor authentication turned on.
     *
     * @param User $user
     *
     * @return void
     * @throws ValidationException
     */
    private function ensureTwoFactorAuthenticationIsEnabled(User $user): void
    {
        if (!$user->hasEnabledTwoFactorAuthentication()) {
            throw ValidationException::withMessages([
                'code' => __('Two-factor authentication isn’t enabled.'),
            ]);
        }
    }
}
