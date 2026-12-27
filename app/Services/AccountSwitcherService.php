<?php

namespace App\Services;

use App\Extensions\KDatabaseSessionHandler;
use App\Models\PushSubscription;
use App\Models\Session;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cookie;

class AccountSwitcherService
{
    /**
     * The encrypted cookie holding the other accounts of a browser.
     *
     * @var string
     */
    private const string COOKIE_NAME = 'switchable_accounts';

    /**
     * The number of accounts that fit in one cookie.
     *
     * @var int
     */
    private const int ACCOUNTS_PER_COOKIE = 20;

    /**
     * The session key holding when the user started adding another account.
     *
     * @var string
     */
    private const string ADDING_SESSION_KEY = 'adding_account_started_at';

    /**
     * The number of seconds the user can take to add another account.
     *
     * @var int
     */
    private const int ADDING_LIFETIME_SECONDS = 60 * 60;

    /**
     * The session key holding the page to return to after signing in.
     *
     * @var string
     */
    private const string INTENDED_URL_SESSION_KEY = 'url.intended';

    /**
     * The session keys a sign-in in progress still needs.
     *
     * @var string[]
     */
    private const array SIGN_IN_SESSION_KEYS = [
        'url',
        'sign-in',
        'success',
        '_flash',
    ];

    /**
     * The credentials of the other accounts by user ID.
     *
     * @var string[]|null
     */
    private ?array $credentials = null;

    /**
     * The other accounts of this browser.
     *
     * @var Collection|null
     */
    private ?Collection $accounts = null;

    /**
     * The other accounts that are still signed in.
     *
     * @var Collection|null
     */
    private ?Collection $signedInAccounts = null;

    /**
     * The impersonation service.
     *
     * @var ImpersonationService
     */
    private ImpersonationService $impersonationService;

    /**
     * Create a new service instance.
     *
     * @param ImpersonationService $impersonationService
     *
     * @return void
     */
    public function __construct(ImpersonationService $impersonationService)
    {
        $this->impersonationService = $impersonationService;
    }

    /**
     * Whether accounts can be added and switched.
     *
     * @return bool
     */
    public function isAvailable(): bool
    {
        return !$this->impersonationService->isImpersonating() && (auth()->check() || $this->accounts()->isNotEmpty());
    }

    /**
     * Returns the other accounts of this browser.
     *
     * @return Collection
     */
    public function accounts(): Collection
    {
        return $this->accounts ??= $this->savedAccounts();
    }

    /**
     * Returns the other accounts that are still signed in on this browser.
     *
     * @return Collection
     */
    public function signedInAccounts(): Collection
    {
        return $this->signedInAccounts ??= $this->verifiedAccounts();
    }

    /**
     * Returns the accounts the signed-in user can post as.
     *
     * @return Collection
     */
    public function authors(): Collection
    {
        $user = auth()->user();

        return $user === null ? new Collection : (new Collection([$user]))->concat($this->signedInAccounts());
    }

    /**
     * Whether the signed-in user is adding another account.
     *
     * @return bool
     */
    public function isAddingAccount(): bool
    {
        return auth()->check()
            && time() - (int) session()->get(self::ADDING_SESSION_KEY, 0) < self::ADDING_LIFETIME_SECONDS
            && !$this->impersonationService->isImpersonating();
    }

    /**
     * Lets the user sign in to another account and come back to the given page.
     *
     * @param string $returnURL
     *
     * @return void
     */
    public function startAddingAccount(string $returnURL): void
    {
        session()->put(self::INTENDED_URL_SESSION_KEY, $returnURL);

        if (auth()->check()) {
            session()->put(self::ADDING_SESSION_KEY, time());
        }
    }

    /**
     * Sets the signed-in account and its session aside.
     *
     * @return void
     */
    public function leaveCurrentAccount(): void
    {
        $user = auth()->user();

        if ($user === null) {
            return;
        }

        $isImpersonating = $this->impersonationService->isImpersonating();

        if (!$isImpersonating) {
            $this->add($user);
        }

        $signInAttributes = session()->only(self::SIGN_IN_SESSION_KEYS);

        auth()->guard('web')->logoutCurrentDevice();

        session()->flush();
        session()->put($signInAttributes);
        session()->migrate($isImpersonating);
    }

    /**
     * Continues the session of one of the other signed-in accounts.
     *
     * @param User $user
     *
     * @return void
     */
    public function switchTo(User $user): void
    {
        $currentUser = auth()->user();
        $credentials = $this->credentials();
        [$sessionID] = $this->parse($credentials[$user->id]);
        unset($credentials[$user->id]);

        $this->save($credentials);

        if ($currentUser !== null) {
            $this->add($currentUser);
        }

        session()->flush();
        session()->setId($sessionID);
        session()->start();
        session()->forget([self::ADDING_SESSION_KEY, self::INTENDED_URL_SESSION_KEY, PushSubscription::SESSION_KEY]);

        auth()->guard('web')->setUser($user);
    }

    /**
     * Signs the account out of this browser.
     *
     * @param User $user
     *
     * @return void
     */
    public function forget(User $user): void
    {
        $credentials = $this->credentials();

        if (!array_key_exists($user->id, $credentials)) {
            return;
        }

        [$sessionID] = $this->parse($credentials[$user->id]);

        if ($sessionID !== session()->getId()) {
            Session::where([
                ['id', '=', $sessionID],
                ['user_id', '=', $user->id],
            ])->first()?->delete();
        }

        unset($credentials[$user->id]);
        $this->save($credentials);
    }

    /**
     * Keeps the accounts readable when a sign-in returns from another site.
     *
     * @return void
     */
    public function allowCrossSiteReturn(): void
    {
        $this->queueCookies($this->credentials(), 'none');
    }

    /**
     * Adds the signed-in user to the other accounts of this browser.
     *
     * @param User $user
     *
     * @return void
     */
    private function add(User $user): void
    {
        $this->forget($user);

        $this->save($this->credentials() + [$user->id => session()->getId() . '|' . $this->passwordFingerprint($user)]);
    }

    /**
     * Returns the users of the saved accounts.
     *
     * @return Collection
     */
    private function savedAccounts(): Collection
    {
        $userIDs = array_diff(array_keys($this->credentials()), [auth()->id()]);

        if (empty($userIDs) || $this->impersonationService->isImpersonating()) {
            return new Collection;
        }

        return User::with(['media'])
            ->findMany($userIDs)
            ->sortBy('username', SORT_NATURAL | SORT_FLAG_CASE)
            ->values();
    }

    /**
     * Returns the saved accounts whose session and password are unchanged.
     *
     * @return Collection
     */
    private function verifiedAccounts(): Collection
    {
        $accounts = $this->accounts();

        if ($accounts->isEmpty()) {
            return $accounts;
        }

        $credentials = array_map($this->parse(...), $this->credentials());
        $userIDs = Session::whereIn('id', array_column($credentials, 0))
            ->where('last_activity', '>=', now()->subMinutes(KDatabaseSessionHandler::SIGNED_IN_LIFETIME_MINUTES)->getTimestamp())
            ->pluck('user_id', 'id');

        return $accounts->filter(function (User $user) use ($credentials, $userIDs) {
            [$sessionID, $passwordFingerprint] = $credentials[$user->id];

            return (int) $userIDs->get($sessionID) === $user->id
                && hash_equals($this->passwordFingerprint($user), $passwordFingerprint);
        })->values();
    }

    /**
     * Returns the value that changes with the user's password.
     *
     * @param User $user
     *
     * @return string
     */
    private function passwordFingerprint(User $user): string
    {
        return substr(auth()->guard('web')->hashPasswordForCookie($user->getAuthPassword()), 0, 32);
    }

    /**
     * Returns the session ID and password fingerprint of the given credentials.
     *
     * @param string $credentials
     *
     * @return string[]
     */
    private function parse(string $credentials): array
    {
        return array_pad(explode('|', $credentials, 2), 2, '');
    }

    /**
     * Returns the credentials of the other accounts by user ID.
     *
     * @return string[]
     */
    private function credentials(): array
    {
        if ($this->credentials !== null) {
            return $this->credentials;
        }

        $this->credentials = [];

        for ($index = 0; ($cookie = request()->cookie($this->cookieName($index))) !== null; $index++) {
            $this->credentials += array_filter((array) json_decode((string) $cookie, true), is_string(...));
        }

        return $this->credentials;
    }

    /**
     * Saves the credentials of the other accounts on this browser.
     *
     * @param string[] $credentials
     *
     * @return void
     */
    private function save(array $credentials): void
    {
        $this->credentials = $credentials;
        $this->accounts = null;
        $this->signedInAccounts = null;

        $this->queueCookies($credentials);
    }

    /**
     * Writes the credentials to as many cookies as they need.
     *
     * @param string[]    $credentials
     * @param string|null $sameSite
     *
     * @return void
     */
    private function queueCookies(array $credentials, ?string $sameSite = null): void
    {
        $chunks = array_chunk($credentials, self::ACCOUNTS_PER_COOKIE, true);

        foreach ($chunks as $index => $chunk) {
            Cookie::queue(cookie($this->cookieName($index), json_encode($chunk), KDatabaseSessionHandler::SIGNED_IN_LIFETIME_MINUTES, sameSite: $sameSite));
        }

        for ($index = count($chunks); request()->hasCookie($this->cookieName($index)) || Cookie::hasQueued($this->cookieName($index)); $index++) {
            Cookie::queue(Cookie::forget($this->cookieName($index)));
        }
    }

    /**
     * Returns the name of the cookie at the given position.
     *
     * @param int $index
     *
     * @return string
     */
    private function cookieName(int $index): string
    {
        return $index === 0 ? self::COOKIE_NAME : self::COOKIE_NAME . '_' . $index;
    }
}
