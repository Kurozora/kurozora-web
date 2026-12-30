<?php

namespace App\Http\Controllers\Web\Auth;

use App\Actions\Web\Auth\PrepareAuthenticatedSession;
use App\Actions\Web\Auth\RedirectIfHasLocalLibrary;
use App\Http\Controllers\Controller;
use App\Http\Requests\Web\PasskeySignUpRequest;
use App\Http\Requests\Web\TwoFactorSignInRequest;
use App\Models\User;
use App\Services\AccountSwitcherService;
use App\Services\PasskeyService;
use Hash;
use Illuminate\Auth\Events\Registered;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Pipeline\Pipeline;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Passkeys\Actions\GenerateRegistrationOptions;
use Laravel\Passkeys\Actions\GenerateVerificationOptions;
use Laravel\Passkeys\Actions\StorePasskey;
use Laravel\Passkeys\Actions\VerifyPasskey;
use Laravel\Passkeys\Http\Requests\PasskeyRegistrationRequest;
use Laravel\Passkeys\Http\Requests\PasskeyVerificationRequest;
use Laravel\Passkeys\Support\WebAuthn;
use Webauthn\PublicKeyCredentialCreationOptions;
use Webauthn\PublicKeyCredentialRequestOptions;

class PasskeyController extends Controller
{
    /**
     * Returns the options for signing in with a passkey.
     *
     * @param Request                     $request
     * @param GenerateVerificationOptions $generateVerificationOptions
     *
     * @return JsonResponse
     */
    public function signInOptions(Request $request, GenerateVerificationOptions $generateVerificationOptions): JsonResponse
    {
        session(['hasLocalLibrary' => $request->boolean('hasLocalLibrary')]);

        return $this->verificationOptionsResponse($generateVerificationOptions());
    }

    /**
     * Signs in the owner of the given passkey.
     *
     * @param PasskeyVerificationRequest $request
     * @param VerifyPasskey              $verifyPasskey
     *
     * @return JsonResponse
     */
    public function signIn(PasskeyVerificationRequest $request, VerifyPasskey $verifyPasskey): JsonResponse
    {
        $passkey = $verifyPasskey($request->credential(), $request->verificationOptions());

        return $this->signInUser($passkey->user);
    }

    /**
     * Stores the account details for signing up with a passkey.
     *
     * @param PasskeySignUpRequest $request
     *
     * @return Response
     */
    public function prepareSignUp(PasskeySignUpRequest $request): Response
    {
        $data = $request->validated();

        session([
            'passkeySignUp' => [
                'username' => $data['username'],
                'email' => $data['email'],
            ],
            'hasLocalLibrary' => (bool) ($data['hasLocalLibrary'] ?? false),
        ]);

        return response()->noContent();
    }

    /**
     * Returns the options for creating the passkey of a new account.
     *
     * @param PasskeyService $passkeyService
     *
     * @return JsonResponse
     * @throws ValidationException
     */
    public function signUpOptions(PasskeyService $passkeyService): JsonResponse
    {
        $signUp = $this->pendingSignUp(session('passkeySignUp'));

        return $this->registrationOptionsResponse($passkeyService->newAccountRegistrationOptions($signUp['username'], $signUp['email']));
    }

    /**
     * Creates an account with the given passkey and signs it in.
     *
     * @param PasskeyRegistrationRequest $request
     * @param StorePasskey               $storePasskey
     *
     * @return JsonResponse
     * @throws ValidationException
     */
    public function signUp(PasskeyRegistrationRequest $request, StorePasskey $storePasskey): JsonResponse
    {
        $signUp = $this->pendingSignUp(session()->pull('passkeySignUp'));
        $registrationOptions = $request->registrationOptions();

        try {
            $user = User::withoutSyncingToSearch(fn () => DB::transaction(function () use ($request, $storePasskey, $signUp, $registrationOptions) {
                $user = User::create([
                    'username' => $signUp['username'],
                    'email' => $signUp['email'],
                    'password' => Hash::make(Str::random(30)),
                    'can_change_username' => false,
                    'tv_rating' => 4
                ]);

                $storePasskey($user, $request->string('name')->toString(), $request->credential(), $registrationOptions);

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

        $user->searchable();

        event(new Registered($user));

        session()->flash('success', __('Account created successfully! Please check your email for confirmation.'));

        return $this->signInUser($user);
    }

    /**
     * Returns the options for confirming it's a signed-in user with a passkey.
     *
     * @param Request                     $request
     * @param GenerateVerificationOptions $generateVerificationOptions
     *
     * @return JsonResponse
     */
    public function confirmOptions(Request $request, GenerateVerificationOptions $generateVerificationOptions): JsonResponse
    {
        return $this->verificationOptionsResponse($generateVerificationOptions($this->confirmingUser($request)));
    }

    /**
     * Confirms it's a signed-in user with one of their passkeys.
     *
     * @param PasskeyVerificationRequest $request
     * @param VerifyPasskey              $verifyPasskey
     *
     * @return JsonResponse
     */
    public function confirm(PasskeyVerificationRequest $request, VerifyPasskey $verifyPasskey): JsonResponse
    {
        $user = $this->confirmingUser($request);

        $verifyPasskey($request->credential(), $request->verificationOptions(), $user);

        session(['passkeyIdentityConfirmation' => [
            'user_id' => $user->id,
            'confirmed_at' => time(),
        ]]);

        return response()->json();
    }

    /**
     * Returns the account of this browser that confirms it's them.
     *
     * @param Request $request
     *
     * @return User
     */
    private function confirmingUser(Request $request): User
    {
        if (!$request->query->has('account')) {
            return auth()->user();
        }

        return app(AccountSwitcherService::class)->authors()->firstWhere('slug', '=', $request->query('account')) ?? abort(404);
    }

    /**
     * Returns the options for adding a passkey to the signed-in user.
     *
     * @param GenerateRegistrationOptions $generateRegistrationOptions
     *
     * @return JsonResponse
     */
    public function registrationOptions(GenerateRegistrationOptions $generateRegistrationOptions): JsonResponse
    {
        return $this->registrationOptionsResponse($generateRegistrationOptions(auth()->user()));
    }

    /**
     * Adds the given passkey to the signed-in user.
     *
     * @param PasskeyRegistrationRequest $request
     * @param StorePasskey               $storePasskey
     *
     * @return JsonResponse
     */
    public function store(PasskeyRegistrationRequest $request, StorePasskey $storePasskey): JsonResponse
    {
        $passkey = $storePasskey(auth()->user(), $request->string('name')->toString(), $request->credential(), $request->registrationOptions());

        return response()->json(['name' => $passkey->name]);
    }

    /**
     * Returns the pending passkey sign up.
     *
     * @param array|null $signUp
     *
     * @return array{username: string, email: string}
     * @throws ValidationException
     */
    private function pendingSignUp(?array $signUp): array
    {
        return $signUp ?? throw ValidationException::withMessages([
            'credential' => __('Passkey sign up session expired. Please try again.'),
        ]);
    }

    /**
     * Signs in the given user and returns where to go next.
     *
     * @param User $user
     *
     * @return JsonResponse
     */
    private function signInUser(User $user): JsonResponse
    {
        $hasLocalLibrary = session()->pull('hasLocalLibrary', false);

        if ($user->hasEnabledTwoFactorAuthentication()) {
            TwoFactorSignInRequest::challenge($user, $hasLocalLibrary);

            return response()->json(['redirect' => route('two-factor.sign-in')]);
        }

        $request = request()->merge(['hasLocalLibrary' => $hasLocalLibrary]);

        app(AccountSwitcherService::class)->leaveCurrentAccount();
        auth()->login($user);

        $response = (new Pipeline(app()))->send($request)->through([
            PrepareAuthenticatedSession::class,
            RedirectIfHasLocalLibrary::class,
        ])->then(function () {
            return redirect()->intended();
        });

        return response()->json(['redirect' => $response->getTargetUrl()]);
    }

    /**
     * Stores the given verification options and returns them for the browser.
     *
     * @param PublicKeyCredentialRequestOptions $options
     *
     * @return JsonResponse
     */
    private function verificationOptionsResponse(PublicKeyCredentialRequestOptions $options): JsonResponse
    {
        session(['passkey.verification_options' => WebAuthn::toJson($options)]);

        return response()->json(['options' => WebAuthn::toBrowserArray($options)]);
    }

    /**
     * Stores the given registration options and returns them for the browser.
     *
     * @param PublicKeyCredentialCreationOptions $options
     *
     * @return JsonResponse
     */
    private function registrationOptionsResponse(PublicKeyCredentialCreationOptions $options): JsonResponse
    {
        session(['passkey.registration_options' => WebAuthn::toJson($options)]);

        return response()->json(['options' => WebAuthn::toBrowserArray($options)]);
    }
}
