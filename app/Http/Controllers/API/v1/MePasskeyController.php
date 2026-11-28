<?php

namespace App\Http\Controllers\API\v1;

use App\Helpers\IdentityConfirmation;
use App\Helpers\JSONResult;
use App\Http\Controllers\Controller;
use App\Http\Requests\ConfirmIdentityRequest;
use App\Http\Requests\StorePasskeyRequest;
use App\Http\Resources\PasskeyCreationOptionsResource;
use App\Http\Resources\PasskeyOptionsResource;
use App\Http\Resources\PasskeyResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;
use Laravel\Passkeys\Actions\DeletePasskey;
use Laravel\Passkeys\Actions\GenerateRegistrationOptions;
use Laravel\Passkeys\Actions\GenerateVerificationOptions;
use Laravel\Passkeys\Actions\StorePasskey;
use Laravel\Passkeys\Support\WebAuthn;
use Webauthn\PublicKeyCredentialCreationOptions;

class MePasskeyController extends Controller
{
    /**
     * The number of minutes the passkey options stay usable.
     *
     * @var int
     */
    private const int OPTIONS_LIFETIME_MINUTES = 5;

    /**
     * Returns the authenticated user's passkeys, newest first.
     *
     * @return JsonResponse
     */
    public function index(): JsonResponse
    {
        $passkeys = auth()->user()->passkeys()
            ->latest()
            ->get();

        return JSONResult::success([
            'data' => PasskeyResource::collection($passkeys)
        ]);
    }

    /**
     * Returns the options for adding a passkey to the authenticated user.
     *
     * @param ConfirmIdentityRequest      $request
     * @param GenerateRegistrationOptions $generateRegistrationOptions
     *
     * @return JsonResponse
     */
    public function registrationOptions(ConfirmIdentityRequest $request, GenerateRegistrationOptions $generateRegistrationOptions): JsonResponse
    {
        $user = auth()->user();
        $options = $generateRegistrationOptions($user);

        Cache::put($this->registrationOptionsCacheKey($user), WebAuthn::toJson($options), now()->addMinutes(self::OPTIONS_LIFETIME_MINUTES));

        return JSONResult::success([
            'data' => [
                PasskeyCreationOptionsResource::make($options)
                    ->withHref(route('api.me.passkeys.options', [], false))
            ]
        ]);
    }

    /**
     * Adds the given passkey to the authenticated user.
     *
     * @param StorePasskeyRequest $request
     * @param StorePasskey        $storePasskey
     *
     * @return JsonResponse
     * @throws ValidationException
     */
    public function store(StorePasskeyRequest $request, StorePasskey $storePasskey): JsonResponse
    {
        $user = auth()->user();
        $serializedOptions = Cache::pull($this->registrationOptionsCacheKey($user));

        if ($serializedOptions === null) {
            throw ValidationException::withMessages([
                'credential' => __('Passkey registration session expired. Please try again.'),
            ]);
        }

        $passkey = $storePasskey($user, $request->validated('name'), $request->credential(), WebAuthn::fromJson($serializedOptions, PublicKeyCredentialCreationOptions::class));

        return JSONResult::success([
            'data' => PasskeyResource::collection([$passkey])
        ]);
    }

    /**
     * Removes the passkey with the given credential ID from the authenticated user.
     *
     * @param ConfirmIdentityRequest $request
     * @param string                 $credentialID
     * @param DeletePasskey          $deletePasskey
     *
     * @return JsonResponse
     */
    public function delete(ConfirmIdentityRequest $request, string $credentialID, DeletePasskey $deletePasskey): JsonResponse
    {
        $user = auth()->user();
        $passkey = $user->passkeys()
            ->where('credential_id', '=', $credentialID)
            ->firstOrFail();

        $deletePasskey($user, $passkey);

        return JSONResult::success();
    }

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
                    ->withHref(route('api.me.passkeys.confirm.options', [], false))
            ]
        ]);
    }

    /**
     * Returns the cache key of the options for adding a passkey to the given user.
     *
     * @param User $user
     *
     * @return string
     */
    private function registrationOptionsCacheKey(User $user): string
    {
        return 'passkey-registration-options:' . $user->id;
    }
}
