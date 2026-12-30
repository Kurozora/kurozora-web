<?php

namespace App\Helpers;

use App\Models\User;
use Illuminate\Support\Facades\Cookie;

class IdentityConfirmation
{
    /**
     * The name of the cookie that remembers the method the user last confirmed with.
     *
     * @var string
     */
    private const string LAST_METHOD_COOKIE = 'identity_method';

    /**
     * The session key holding when the user signed in.
     *
     * @var string
     */
    private const string SIGNED_IN_SESSION_KEY = 'signed_in_at';

    /**
     * The number of seconds a sign-in counts as a confirmation.
     *
     * @var int
     */
    private const int SIGN_IN_LIFETIME_SECONDS = 5 * 60;

    private function __construct() { }

    /**
     * Returns the methods the given user can confirm it's them with.
     *
     * @param User $user
     *
     * @return string[]
     */
    static function methods(User $user): array
    {
        return array_values(array_filter([
            $user->hasPasskeysEnabled() ? 'passkey' : null,
            !empty($user->siwa_id) ? 'apple' : null,
            'password',
        ]));
    }

    /**
     * Returns the method the user last confirmed with, or the first of the given methods.
     *
     * @param string[] $methods
     *
     * @return string
     */
    static function defaultMethod(array $methods): string
    {
        $lastMethod = request()->cookie(self::LAST_METHOD_COOKIE);

        return in_array($lastMethod, $methods, true) ? $lastMethod : $methods[0];
    }

    /**
     * Returns the cache key of the passkey options the given user confirms with in the app.
     *
     * @param User $user
     *
     * @return string
     */
    static function passkeyOptionsCacheKey(User $user): string
    {
        return 'passkey-identity-options:' . $user->id;
    }

    /**
     * Returns the cache key of the passkey credential the given user last confirmed with in the app.
     *
     * @param User $user
     *
     * @return string
     */
    static function passkeyConfirmationCacheKey(User $user): string
    {
        return 'passkey-identity-confirmation:' . $user->id;
    }

    /**
     * Remembers the given method as the one the user last confirmed with.
     *
     * @param string $method
     *
     * @return void
     */
    static function remember(string $method): void
    {
        Cookie::queue(cookie()->forever(self::LAST_METHOD_COOKIE, $method));
    }

    /**
     * Remembers that the user signed in just now.
     *
     * @return void
     */
    static function rememberSignIn(): void
    {
        session()->put(self::SIGNED_IN_SESSION_KEY, time());
    }

    /**
     * Whether the user signed in just now.
     *
     * @return bool
     */
    static function justSignedIn(): bool
    {
        return time() - (int) session()->get(self::SIGNED_IN_SESSION_KEY, 0) <= self::SIGN_IN_LIFETIME_SECONDS;
    }
}
