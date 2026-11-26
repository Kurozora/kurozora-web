<?php

namespace App\Http\Controllers\Web\Auth;

use App\Actions\Web\Auth\PrepareAuthenticatedSession;
use App\Actions\Web\Auth\RedirectIfHasLocalLibrary;
use App\Http\Controllers\Controller;
use App\Models\User;
use Hash;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pipeline\Pipeline;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;
use Laravel\Socialite\Two\User as SocialiteUser;
use Laravel\Socialite\Facades\Socialite;
use Random\RandomException;

class SignInWithAppleController extends Controller
{
    private const int AUTHORIZATION_CODE_LIFETIME_SECONDS = 5 * 60;
    private const int AUTHORIZATION_CODE_LOCK_SECONDS = 30;

    /**
     * Redirect the user to Apple to sign in.
     *
     * @param Request $request
     *
     * @return \Symfony\Component\HttpFoundation\RedirectResponse
     */
    public function signIn(Request $request): \Symfony\Component\HttpFoundation\RedirectResponse
    {
        session(['hasLocalLibrary' => $request->boolean('hasLocalLibrary')]);

        // Apple's cross-site callback only carries SameSite=None cookies.
        Cookie::queue(cookie(session()->getName(), session()->getId(), config('session.lifetime'), sameSite: 'none'));

        return Socialite::driver('apple')
            ->redirect();
    }

    /**
     * Handle the providers callback
     *
     * @param Request $request
     *
     * @return RedirectResponse
     * @throws LockTimeoutException
     */
    public function callback(Request $request): RedirectResponse
    {
        $request->merge(['hasLocalLibrary' => session('hasLocalLibrary')]);
        session()->forget(['hasLocalLibrary']);

        auth()->login($this->getUser($request->string('code')->toString()), true);

        return $this->signInPipeline($request)->then(function () {
            return redirect()->intended();
        });
    }

    /**
     * Get the authentication pipeline instance.
     *
     * @param Request $request
     *
     * @return Pipeline
     */
    protected function signInPipeline(Request $request): Pipeline
    {
        return (new Pipeline(app()))->send($request)->through([
            PrepareAuthenticatedSession::class,
            RedirectIfHasLocalLibrary::class,
        ]);
    }

    /**
     * Returns the user that the given authorization code signs in.
     *
     * @param string $authorizationCode
     *
     * @return User
     * @throws LockTimeoutException
     */
    protected function getUser(string $authorizationCode): User
    {
        $cacheKey = 'siwa_authorization_code_' . hash('sha256', $authorizationCode);

        return Cache::lock($cacheKey . '_lock', self::AUTHORIZATION_CODE_LOCK_SECONDS)
            ->block(self::AUTHORIZATION_CODE_LOCK_SECONDS, function () use ($cacheKey) {
                $userID = Cache::get($cacheKey);

                if ($userID !== null) {
                    return User::findOrFail($userID);
                }

                /** @var SocialiteUser $socialiteUser */
                $socialiteUser = Socialite::driver('apple')->user();
                $user = $this->findOrCreateUser($socialiteUser);
                Cache::put($cacheKey, $user->id, self::AUTHORIZATION_CODE_LIFETIME_SECONDS);

                return $user;
            });
    }

    /**
     * Returns the user for the given Apple Account.
     *
     * @param SocialiteUser $socialiteUser
     *
     * @return User
     * @throws RandomException
     */
    protected function findOrCreateUser(SocialiteUser $socialiteUser): User
    {
        $subject = $socialiteUser->getId();
        $email = filter_var($socialiteUser->getRaw()['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN) ? $socialiteUser->getEmail() : null;
        $user = User::firstWhere('siwa_id', $subject);

        if (empty($user) && !empty($email)) {
            $user = User::firstWhere('email', $email);

            if (!empty($user) && empty($user->siwa_id)) {
                $user->update([
                    'siwa_id' => $subject
                ]);
            }
        }

        if (empty($user)) {
            $user = $this->signUpUser($socialiteUser, $email);
        }

        return $user;
    }

    /**
     * Creates a new user from the given payload.
     *
     * @param SocialiteUser $socialiteUser
     * @param null|string   $email
     *
     * @return User
     * @throws RandomException
     */
    protected function signUpUser(SocialiteUser $socialiteUser, ?string $email): User
    {
        try {
            return User::create([
                'username' => $socialiteUser->getName() ?? User::defaultUsername(),
                'email' => $email,
                'siwa_id' => $socialiteUser->getId(),
                'email_verified_at' => now(),
                'password' => Hash::make(Str::random(30)),
                'can_change_username' => true,
                'tv_rating' => 4
            ]);
        } catch (UniqueConstraintViolationException $exception) {
            $user = User::where('siwa_id', $socialiteUser->getId())
                ->when($email !== null, function ($query) use ($email) {
                    $query->orWhere('email', $email);
                })
                ->first();

            return $user ?? throw $exception;
        }
    }
}
