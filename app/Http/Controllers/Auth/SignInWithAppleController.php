<?php

namespace App\Http\Controllers\Auth;

use App\Contracts\DeletesUsers;
use App\Helpers\AppleAuthKeys;
use App\Helpers\JSONResult;
use App\Http\Controllers\Controller;
use App\Http\Requests\SignInWithAppleLinkRequest;
use App\Http\Requests\SignInWithAppleRequest;
use App\Http\Requests\SignInWithAppleUpdateRequest;
use App\Http\Resources\UserResource;
use App\Models\PersonalAccessToken;
use App\Models\User;
use Exception;
use Firebase\JWT\JWK;
use Firebase\JWT\JWT;
use Hash;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;
use stdClass;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;

class SignInWithAppleController extends Controller
{
    /**
     * Sign in with Apple.
     *
     * @param SignInWithAppleRequest $request
     *
     * @return JsonResponse
     * @throws AuthenticationException
     */
    public function signIn(SignInWithAppleRequest $request): JsonResponse
    {
        $data = $request->validated();

        $claims = $this->decode($data['token']);
        $user = $this->getUser($claims);

        $newToken = $user->createToken($user->username . '’s ' . $data['device_model']);
        /** @var PersonalAccessToken $personalAccessToken */
        $personalAccessToken = $newToken->accessToken;

        $user->createSessionAttributes($personalAccessToken, [
            'platform' => $data['platform'],
            'platform_version' => $data['platform_version'],
            'device_vendor' => $data['device_vendor'],
            'device_model' => $data['device_model'],
        ], true);

        $shouldSetupAccount = $user->wasRecentlyCreated;
        $response = [
            'authenticationToken' => $newToken->plainTextToken,
            'action' => $shouldSetupAccount ? 'setupAccount' : 'signIn'
        ];

        if (!$shouldSetupAccount) {
            $response = array_merge($response, [
                'data' => [
                    UserResource::make($user)->includingAccessToken($personalAccessToken)
                ]
            ]);
        }

        // Return sign in response
        return JSONResult::success($response);
    }

    /**
     * Links Sign in with Apple to the authenticated user's account.
     *
     * @param SignInWithAppleLinkRequest $request
     *
     * @return JsonResponse
     * @throws AuthenticationException
     */
    public function link(SignInWithAppleLinkRequest $request): JsonResponse
    {
        $data = $request->validated();
        $user = auth()->user();
        $claims = $this->decode($data['token']);

        if (empty($claims->sub)) {
            throw new AuthenticationException('The request wasn’t accepted due to an issue with the credentials.');
        }

        $isLinkedToAnotherUser = User::where('siwa_id', $claims->sub)
            ->whereKeyNot($user->id)
            ->exists();

        if ($isLinkedToAnotherUser) {
            throw new ConflictHttpException(__('This Apple Account is already linked to another Kurozora account. Sign in with Apple to use that account instead.'));
        }

        $attributes = [
            'siwa_id' => $claims->sub
        ];

        if ($request->boolean('use_apple_email')) {
            $email = $this->verifiedEmail($claims);

            if (empty($email)) {
                throw new ConflictHttpException(__('Your Apple Account didn’t share a verified email address.'));
            }

            $isEmailUsedByAnotherUser = User::where('email', $email)
                ->whereKeyNot($user->id)
                ->exists();

            if ($isEmailUsedByAnotherUser) {
                throw new ConflictHttpException(__('This email address is already used by another Kurozora account.'));
            }

            $attributes = array_merge($attributes, [
                'email' => $email,
                'email_verified_at' => now(),
                'email_suspended' => false
            ]);
        }

        $user->update($attributes);

        return JSONResult::success();
    }

    /**
     * Update Sign in with Apple preferences.
     *
     * @param SignInWithAppleUpdateRequest $request
     * @param DeletesUsers                 $deleter
     *
     * @return JsonResponse
     * @throws AuthenticationException
     */
    public function update(SignInWithAppleUpdateRequest $request, DeletesUsers $deleter): JsonResponse
    {
        $data = $request->validated();

        $claims = $this->decode($data['payload']);

        // Apple documents the events claim as an object, but sends it as a JSON string
        $events = $claims->events ?? null;
        if (is_string($events)) {
            $events = json_decode($events);
        }

        $user = empty($events->sub) ? null : User::firstWhere('siwa_id', $events->sub);

        if (empty($user)) {
            return JSONResult::success();
        }

        switch ($events->type ?? null) {
            case 'email-enabled':
                $user->update([
                    'email_suspended' => false
                ]);
                break;
            case 'email-disabled':
                $user->update([
                    'email_suspended' => true
                ]);
                break;
            case 'consent-revoked':
            case 'account-deleted':
                $deleter->delete($user);
                break;
        }

        return JSONResult::success();
    }

    /**
     * Decodes and validates a token signed by Sign in with Apple.
     *
     * @param string $token
     *
     * @return stdClass
     * @throws AuthenticationException
     */
    protected function decode(string $token): stdClass
    {
        $keys = AppleAuthKeys::get();

        // If there are no keys, show an error
        if (empty($keys)) {
            throw new ServiceUnavailableHttpException(null, 'Sorry, "Sign in with Apple" is not available at this moment due to an issue with Apple.');
        }

        try {
            $claims = JWT::decode($token, JWK::parseKeySet($keys));
        } catch (Exception $exception) {
            throw new AuthenticationException('The request wasn’t accepted due to an issue with the credentials.');
        }

        // Validate the token is from correct issuer and generated by Kurozora
        if (!$this->validated($claims)) {
            throw new AuthenticationException('The request wasn’t accepted due to an issue with the credentials.');
        }

        return $claims;
    }

    /**
     * Confirms the validity of the given claims.
     *
     * @param stdClass $claims
     *
     * @return bool
     */
    protected function validated(stdClass $claims): bool
    {
        return ($claims->iss ?? null) === 'https://appleid.apple.com'
            && ($claims->aud ?? null) === config('app.ios.bundle_id');
    }

    /**
     * Find the user's account, or create one if it doesn't exist.
     *
     * @param stdClass $claims
     *
     * @return User
     * @throws AuthenticationException
     */
    protected function getUser(stdClass $claims): User
    {
        if (empty($claims->sub)) {
            throw new AuthenticationException('The request wasn’t accepted due to an issue with the credentials.');
        }

        $email = $this->verifiedEmail($claims);
        $user = User::where('siwa_id', $claims->sub)
            ->withProfileEagerLoad()
            ->first();

        if (empty($user) && !empty($email)) {
            $user = User::where('email', $email)
                ->withProfileEagerLoad()
                ->first();

            if (!empty($user) && empty($user->siwa_id)) {
                $user->update([
                    'siwa_id' => $claims->sub
                ]);
            }
        }

        if (empty($user)) {
            $user = $this->signUpUser($email, $claims->sub)
                ->setRelation('achievements', collect())
                ->setRelation('tokens', collect())
                ->setRelation('sessions', collect())
                ->setAttribute('followers_count', 0)
                ->setAttribute('following_count', 0);
        }

        return $user;
    }

    /**
     * The email address in the given claims, if Apple verified it.
     *
     * @param stdClass $claims
     *
     * @return null|string
     */
    protected function verifiedEmail(stdClass $claims): ?string
    {
        if (empty($claims->email)) {
            return null;
        }

        return filter_var($claims->email_verified ?? false, FILTER_VALIDATE_BOOLEAN) ? $claims->email : null;
    }

    /**
     * Creates a new user from the given payload.
     *
     * @param null|string $email
     * @param string      $siwaID
     *
     * @return User|null
     */
    protected function signUpUser(?string $email, string $siwaID): ?User
    {
        try {
            return User::create([
                'username' => User::defaultUsername(),
                'email' => $email,
                'siwa_id' => $siwaID,
                'email_verified_at' => now(),
                'password' => Hash::make(Str::random(30)),
                'can_change_username' => true,
                'tv_rating' => 4
            ]);
        } catch (UniqueConstraintViolationException $exception) {
            $user = User::where('siwa_id', $siwaID)
                ->when($email !== null, function ($query) use ($email) {
                    $query->orWhere('email', $email);
                })
                ->withProfileEagerLoad()
                ->first();

            return $user ?? throw $exception;
        }
    }
}
