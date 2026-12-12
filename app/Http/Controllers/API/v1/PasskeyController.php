<?php

namespace App\Http\Controllers\API\v1;

use App\Enums\MediaCollection;
use App\Helpers\JSONResult;
use App\Http\Controllers\Controller;
use App\Http\Requests\CreatePasskeyAccountRequest;
use App\Http\Requests\PasskeySignInRequest;
use App\Http\Requests\Web\PasskeySignUpRequest;
use App\Http\Resources\PasskeyCreationOptionsResource;
use App\Http\Resources\PasskeyOptionsResource;
use App\Http\Resources\UserResource;
use App\Models\PersonalAccessToken;
use App\Models\TwoFactorChallenge;
use App\Models\User;
use App\Services\PasskeyService;
use Hash;
use Illuminate\Auth\Events\Registered;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Passkeys\Actions\GenerateVerificationOptions;
use Laravel\Passkeys\Actions\StorePasskey;
use Laravel\Passkeys\Actions\VerifyPasskey;
use Laravel\Passkeys\Support\WebAuthn;
use Random\RandomException;
use Spatie\MediaLibrary\MediaCollections\Exceptions\FileCannotBeAdded;
use Spatie\MediaLibrary\MediaCollections\Exceptions\FileDoesNotExist;
use Spatie\MediaLibrary\MediaCollections\Exceptions\FileIsTooBig;
use Webauthn\PublicKeyCredentialCreationOptions;
use Webauthn\PublicKeyCredentialRequestOptions;

class PasskeyController extends Controller
{
    /**
     * The number of minutes the passkey options stay usable.
     *
     * @var int
     */
    private const int OPTIONS_LIFETIME_MINUTES = 5;

    /**
     * Returns the options for signing in with a passkey.
     *
     * @param GenerateVerificationOptions $generateVerificationOptions
     *
     * @return JsonResponse
     */
    public function signInOptions(GenerateVerificationOptions $generateVerificationOptions): JsonResponse
    {
        $options = $generateVerificationOptions();

        Cache::put($this->signInOptionsCacheKey($options->challenge), WebAuthn::toJson($options), now()->addMinutes(self::OPTIONS_LIFETIME_MINUTES));

        return JSONResult::success([
            'data' => [
                PasskeyOptionsResource::make($options)
                    ->withHref(route('api.users.passkeys.sign-in.options', [], false))
            ]
        ]);
    }

    /**
     * Signs in the owner of the given passkey and issues an access token.
     *
     * @param PasskeySignInRequest $request
     * @param VerifyPasskey        $verifyPasskey
     *
     * @return JsonResponse
     * @throws ValidationException
     */
    public function signIn(PasskeySignInRequest $request, VerifyPasskey $verifyPasskey): JsonResponse
    {
        $data = $request->validated();
        $credential = $request->credential();
        $serializedOptions = Cache::pull($this->signInOptionsCacheKey($credential->response->clientDataJSON->challenge));

        if ($serializedOptions === null) {
            throw ValidationException::withMessages([
                'credential' => __('Passkey verification session expired. Please try again.'),
            ]);
        }

        $passkey = $verifyPasskey($credential, WebAuthn::fromJson($serializedOptions, PublicKeyCredentialRequestOptions::class));

        $user = User::where('id', '=', $passkey->user_id)
            ->withProfileEagerLoad()
            ->firstOrFail();

        $platformData = [
            'platform' => $data['platform'],
            'platform_version' => $data['platform_version'],
            'device_vendor' => $data['device_vendor'],
            'device_model' => $data['device_model'],
        ];

        if ($user->hasEnabledTwoFactorAuthentication()) {
            return JSONResult::success([
                'two_factor' => true,
                'challenge_token' => TwoFactorChallenge::issue($user, $platformData),
            ]);
        }

        $newToken = $user->createToken($user->username . '’s ' . $data['device_model']);
        /** @var PersonalAccessToken $personalAccessToken */
        $personalAccessToken = $newToken->accessToken;

        $user->createSessionAttributes($personalAccessToken, $platformData, true);

        return JSONResult::success([
            'data' => [
                UserResource::make($user)->includingAccessToken($personalAccessToken),
            ],
            'authenticationToken' => $newToken->plainTextToken
        ]);
    }

    /**
     * Returns the options for creating the passkey of a new account.
     *
     * @param PasskeySignUpRequest $request
     * @param PasskeyService       $passkeyService
     *
     * @return JsonResponse
     */
    public function signUpOptions(PasskeySignUpRequest $request, PasskeyService $passkeyService): JsonResponse
    {
        $data = $request->validated();
        $options = $passkeyService->newAccountRegistrationOptions($data['username'], $data['email']);

        Cache::put($this->signUpCacheKey($options->challenge), [
            'options' => WebAuthn::toJson($options),
            'username' => $data['username'],
            'email' => $data['email'],
        ], now()->addMinutes(self::OPTIONS_LIFETIME_MINUTES));

        return JSONResult::success([
            'data' => [
                PasskeyCreationOptionsResource::make($options)
                    ->withHref(route('api.users.passkeys.sign-up.options', [], false))
            ]
        ]);
    }

    /**
     * Creates an account with the given passkey and issues an access token.
     *
     * @param CreatePasskeyAccountRequest $request
     * @param StorePasskey                $storePasskey
     *
     * @return JsonResponse
     * @throws FileCannotBeAdded
     * @throws FileDoesNotExist
     * @throws FileIsTooBig
     * @throws RandomException
     * @throws ValidationException
     */
    public function signUp(CreatePasskeyAccountRequest $request, StorePasskey $storePasskey): JsonResponse
    {
        $credential = $request->credential();
        $signUp = Cache::pull($this->signUpCacheKey($credential->response->clientDataJSON->challenge));

        if ($signUp === null) {
            throw ValidationException::withMessages([
                'credential' => __('Passkey sign up session expired. Please try again.'),
            ]);
        }

        $registrationOptions = WebAuthn::fromJson($signUp['options'], PublicKeyCredentialCreationOptions::class);

        try {
            $user = User::withoutSyncingToSearch(fn () => DB::transaction(function () use ($request, $storePasskey, $signUp, $credential, $registrationOptions) {
                $user = User::create([
                    'username' => $signUp['username'],
                    'email' => $signUp['email'],
                    'password' => Hash::make(Str::random(30)),
                    'can_change_username' => false,
                    'tv_rating' => 4
                ]);

                $storePasskey($user, $request->validated('name'), $credential, $registrationOptions);

                return $user;
            }));
        } catch (UniqueConstraintViolationException $exception) {
            if (!str_contains($exception->errorInfo[2] ?? '', 'email')) {
                throw $exception;
            }

            throw ValidationException::withMessages([
                'email' => __('validation.unique', ['attribute' => 'email']),
            ]);
        }

        if ($request->hasFile('profileImage') &&
            $request->file('profileImage')->isValid()) {
            $user->updateImageMedia(MediaCollection::Profile(), $request->file('profileImage'));
        }

        $user->searchable();

        event(new Registered($user));

        $data = $request->validated();
        $newToken = $user->createToken($user->username . '’s ' . $data['device_model']);
        /** @var PersonalAccessToken $personalAccessToken */
        $personalAccessToken = $newToken->accessToken;

        $user->createSessionAttributes($personalAccessToken, [
            'platform' => $data['platform'],
            'platform_version' => $data['platform_version'],
            'device_vendor' => $data['device_vendor'],
            'device_model' => $data['device_model'],
        ], true);

        $user = User::where('id', '=', $user->id)
            ->withProfileEagerLoad()
            ->firstOrFail();

        return JSONResult::success([
            'data' => [
                UserResource::make($user)->includingAccessToken($personalAccessToken),
            ],
            'authenticationToken' => $newToken->plainTextToken
        ]);
    }

    /**
     * Returns the cache key of the sign in options with the given challenge.
     *
     * @param string $challenge
     *
     * @return string
     */
    private function signInOptionsCacheKey(string $challenge): string
    {
        return 'passkey-sign-in-options:' . hash('sha256', $challenge);
    }

    /**
     * Returns the cache key of the pending sign up with the given challenge.
     *
     * @param string $challenge
     *
     * @return string
     */
    private function signUpCacheKey(string $challenge): string
    {
        return 'passkey-sign-up:' . hash('sha256', $challenge);
    }
}
