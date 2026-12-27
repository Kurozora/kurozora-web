<?php

namespace App\Http\Controllers\Web\Auth;

use App\Actions\Web\Auth\PrepareAuthenticatedSession;
use App\Actions\Web\Auth\RedirectIfHasLocalLibrary;
use App\Extensions\KDatabaseSessionHandler;
use App\Http\Controllers\Controller;
use App\Http\Requests\Web\TwoFactorSignInRequest;
use App\Models\User;
use App\Services\AccountSwitcherService;
use Hash;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Contracts\View\View;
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
    private const int LINKING_LIFETIME_SECONDS = 10 * 60;
    private const int ADDING_ACCOUNT_LIFETIME_SECONDS = 10 * 60;

    /**
     * Redirect the user to Apple to sign in.
     *
     * @param Request                $request
     * @param AccountSwitcherService $accountSwitcherService
     *
     * @return \Symfony\Component\HttpFoundation\RedirectResponse
     */
    public function signIn(Request $request, AccountSwitcherService $accountSwitcherService): \Symfony\Component\HttpFoundation\RedirectResponse
    {
        $accountSwitcherService->allowCrossSiteReturn();

        session()->forget('siwaLinkingStartedAt');
        session([
            'hasLocalLibrary' => $request->boolean('hasLocalLibrary'),
            'siwaAddingAccountStartedAt' => auth()->check() ? time() : 0,
        ]);

        return $this->redirectToApple();
    }

    /**
     * Redirect the user to Apple to confirm it's them.
     *
     * @return \Symfony\Component\HttpFoundation\RedirectResponse
     */
    public function confirm(): \Symfony\Component\HttpFoundation\RedirectResponse
    {
        session()->forget('siwaAddingAccountStartedAt');

        return $this->redirectToApple();
    }

    /**
     * Redirect the signed-in user to Apple to turn on Sign in with Apple for their account.
     *
     * @return \Symfony\Component\HttpFoundation\RedirectResponse
     */
    public function link(): \Symfony\Component\HttpFoundation\RedirectResponse
    {
        if (auth()->user()->siwa_id !== null) {
            return to_route('profile.settings.account');
        }

        session()->forget('siwaAddingAccountStartedAt');
        session(['siwaLinkingStartedAt' => time()]);

        return $this->redirectToApple();
    }

    /**
     * Show the choice between the Apple Account's email address and the account's own.
     *
     * @return RedirectResponse|View
     */
    public function chooseEmail(): RedirectResponse|View
    {
        $pendingLink = $this->pendingLink();

        if ($pendingLink === null) {
            return to_route('profile.settings.account');
        }

        return view('auth.apple-link-email', [
            'appleEmail' => $pendingLink['email'],
            'currentEmail' => auth()->user()->email,
        ]);
    }

    /**
     * Turn on Sign in with Apple with the email address the user chose.
     *
     * @param Request $request
     *
     * @return RedirectResponse
     */
    public function storeLink(Request $request): RedirectResponse
    {
        $pendingLink = $this->pendingLink();
        session()->forget('siwaPendingLink');

        if ($pendingLink === null) {
            return to_route('profile.settings.account');
        }

        return $this->completeLink(auth()->user(), $pendingLink['id'], $request->boolean('use_apple_email') ? $pendingLink['email'] : null);
    }

    /**
     * Handle the providers callback
     *
     * @param Request                $request
     * @param AccountSwitcherService $accountSwitcherService
     *
     * @return RedirectResponse|View
     * @throws LockTimeoutException
     * @throws RandomException
     */
    public function callback(Request $request, AccountSwitcherService $accountSwitcherService): RedirectResponse|View
    {
        $isLinking = auth()->check() && time() - (int) session()->pull('siwaLinkingStartedAt', 0) < self::LINKING_LIFETIME_SECONDS;
        $isAddingAccount = time() - (int) session()->pull('siwaAddingAccountStartedAt', 0) < self::ADDING_ACCOUNT_LIFETIME_SECONDS;
        $isConfirmingIdentity = auth()->check() && !$isAddingAccount;

        if ($request->filled('error')) {
            if ($isLinking) {
                return to_route('profile.settings.account');
            }

            return $isConfirmingIdentity
                ? view('auth.apple-identity-callback', ['isConfirmed' => false])
                : to_route('sign-in');
        }

        $appleAccount = $this->getAppleAccount($request->string('code')->toString());

        if ($isLinking) {
            return $this->linkAppleAccount($appleAccount);
        }

        if ($isConfirmingIdentity) {
            return $this->confirmIdentity($appleAccount);
        }

        $request->merge(['hasLocalLibrary' => session('hasLocalLibrary')]);
        session()->forget(['hasLocalLibrary']);

        $user = $this->findOrCreateUser($appleAccount);

        if ($user->hasEnabledTwoFactorAuthentication()) {
            TwoFactorSignInRequest::challenge($user, $request->boolean('hasLocalLibrary'));

            return to_route('two-factor.sign-in');
        }

        $accountSwitcherService->leaveCurrentAccount();
        auth()->login($user);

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
     * Returns a redirect to Apple's sign in page.
     *
     * @return \Symfony\Component\HttpFoundation\RedirectResponse
     */
    protected function redirectToApple(): \Symfony\Component\HttpFoundation\RedirectResponse
    {
        // Apple's cross-site callback only carries SameSite=None cookies.
        $lifetime = auth()->check() ? KDatabaseSessionHandler::SIGNED_IN_LIFETIME_MINUTES : config('session.lifetime');
        Cookie::queue(cookie(session()->getName(), session()->getId(), $lifetime, sameSite: 'none'));

        return Socialite::driver('apple')
            ->redirect();
    }

    /**
     * Stores the Apple Account the signed-in user confirmed it's them with.
     *
     * @param array $appleAccount
     *
     * @return View
     */
    protected function confirmIdentity(array $appleAccount): View
    {
        session(['appleIdentityConfirmation' => [
            'id' => $appleAccount['id'],
            'confirmed_at' => time(),
        ]]);

        return view('auth.apple-identity-callback', ['isConfirmed' => true]);
    }

    /**
     * Turns on Sign in with Apple for the signed-in user, or asks which email address to keep first.
     *
     * @param array $appleAccount
     *
     * @return RedirectResponse
     */
    protected function linkAppleAccount(array $appleAccount): RedirectResponse
    {
        $user = auth()->user();

        if ($this->isLinkedToAnotherUser($user, $appleAccount['id'])) {
            return to_route('profile.settings.account.sign-in-with-apple')
                ->with('siwaLinkError', __('This Apple Account is already linked to another Kurozora account. Sign in with Apple to use that account instead.'));
        }

        if ($appleAccount['email'] !== null && strcasecmp($appleAccount['email'], $user->email) !== 0) {
            session(['siwaPendingLink' => [
                'id' => $appleAccount['id'],
                'email' => $appleAccount['email'],
                'created_at' => time(),
            ]]);

            return to_route('siwa.link.email');
        }

        return $this->completeLink($user, $appleAccount['id'], null);
    }

    /**
     * Links the Apple Account to the user with the chosen email address.
     *
     * @param User        $user
     * @param string      $siwaID
     * @param string|null $email
     *
     * @return RedirectResponse
     */
    protected function completeLink(User $user, string $siwaID, ?string $email): RedirectResponse
    {
        if ($this->isLinkedToAnotherUser($user, $siwaID)) {
            return to_route('profile.settings.account.sign-in-with-apple')
                ->with('siwaLinkError', __('This Apple Account is already linked to another Kurozora account. Sign in with Apple to use that account instead.'));
        }

        $attributes = [
            'siwa_id' => $siwaID,
        ];

        if ($email !== null) {
            if (User::where('email', $email)->whereKeyNot($user->id)->exists()) {
                return to_route('profile.settings.account.sign-in-with-apple')
                    ->with('siwaLinkError', __('This email address is already used by another Kurozora account.'));
            }

            $attributes = array_merge($attributes, [
                'email' => $email,
                'email_verified_at' => now(),
                'email_suspended' => false,
            ]);
        }

        $user->update($attributes);

        return to_route('profile.settings.account');
    }

    /**
     * Whether the Apple Account is already linked to a different user.
     *
     * @param User   $user
     * @param string $siwaID
     *
     * @return bool
     */
    protected function isLinkedToAnotherUser(User $user, string $siwaID): bool
    {
        return User::where('siwa_id', $siwaID)
            ->whereKeyNot($user->id)
            ->exists();
    }

    /**
     * The Apple Account waiting for the user to choose an email address.
     *
     * @return array{id: string, email: string, created_at: int}|null
     */
    protected function pendingLink(): ?array
    {
        $pendingLink = session('siwaPendingLink');

        if (!is_array($pendingLink) || time() - $pendingLink['created_at'] >= self::LINKING_LIFETIME_SECONDS) {
            return null;
        }

        return $pendingLink;
    }

    /**
     * Returns the Apple Account that the given authorization code belongs to.
     *
     * @param string $authorizationCode
     *
     * @return array{id: string, name: null|string, email: null|string}
     * @throws LockTimeoutException
     */
    protected function getAppleAccount(string $authorizationCode): array
    {
        $cacheKey = 'siwa_authorization_code_' . hash('sha256', $authorizationCode);

        return Cache::lock($cacheKey . '_lock', self::AUTHORIZATION_CODE_LOCK_SECONDS)
            ->block(self::AUTHORIZATION_CODE_LOCK_SECONDS, function () use ($cacheKey) {
                return Cache::remember($cacheKey, self::AUTHORIZATION_CODE_LIFETIME_SECONDS, function () {
                    /** @var SocialiteUser $socialiteUser */
                    $socialiteUser = Socialite::driver('apple')->user();
                    $isEmailVerified = filter_var($socialiteUser->getRaw()['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN);

                    return [
                        'id' => $socialiteUser->getId(),
                        'name' => $socialiteUser->getName(),
                        'email' => $isEmailVerified ? $socialiteUser->getEmail() : null,
                    ];
                });
            });
    }

    /**
     * Returns the user for the given Apple Account.
     *
     * @param array $appleAccount
     *
     * @return User
     * @throws RandomException
     */
    protected function findOrCreateUser(array $appleAccount): User
    {
        $user = User::firstWhere('siwa_id', $appleAccount['id']);

        if (empty($user) && !empty($appleAccount['email'])) {
            $user = User::firstWhere('email', $appleAccount['email']);

            if (!empty($user) && empty($user->siwa_id)) {
                $user->update([
                    'siwa_id' => $appleAccount['id']
                ]);
            }
        }

        if (empty($user)) {
            $user = $this->signUpUser($appleAccount);
        }

        return $user;
    }

    /**
     * Creates a new user from the given Apple Account.
     *
     * @param array $appleAccount
     *
     * @return User
     * @throws RandomException
     */
    protected function signUpUser(array $appleAccount): User
    {
        try {
            return User::create([
                'username' => $appleAccount['name'] ?? User::defaultUsername(),
                'email' => $appleAccount['email'],
                'siwa_id' => $appleAccount['id'],
                'email_verified_at' => now(),
                'password' => Hash::make(Str::random(30)),
                'can_change_username' => true,
                'tv_rating' => 4
            ]);
        } catch (UniqueConstraintViolationException $exception) {
            $user = User::where('siwa_id', $appleAccount['id'])
                ->when($appleAccount['email'] !== null, function ($query) use ($appleAccount) {
                    $query->orWhere('email', $appleAccount['email']);
                })
                ->first();

            return $user ?? throw $exception;
        }
    }
}
