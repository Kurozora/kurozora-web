<?php

namespace App\Http\Controllers\API\v1;

use App\Helpers\IdentityConfirmation;
use App\Helpers\JSONResult;
use App\Http\Controllers\Controller;
use App\Http\Resources\PasskeyOptionsResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Laravel\Passkeys\Actions\GenerateVerificationOptions;
use Laravel\Passkeys\Support\WebAuthn;

class MePasskeyController extends Controller
{
    /**
     * The number of minutes the passkey options stay usable.
     *
     * @var int
     */
    private const int OPTIONS_LIFETIME_MINUTES = 5;

    /**
     * Returns the options for confirming it's the authenticated user with one of their passkeys.
     *
     * @param GenerateVerificationOptions $generateVerificationOptions
     *
     * @return JsonResponse
     */
    public function confirmOptions(GenerateVerificationOptions $generateVerificationOptions): JsonResponse
    {
        $user = auth()->user();
        $options = $generateVerificationOptions($user);

        Cache::put(IdentityConfirmation::passkeyOptionsCacheKey($user), WebAuthn::toJson($options), now()->addMinutes(self::OPTIONS_LIFETIME_MINUTES));

        return JSONResult::success([
            'data' => [
                PasskeyOptionsResource::make($options)
            ]
        ]);
    }
}
