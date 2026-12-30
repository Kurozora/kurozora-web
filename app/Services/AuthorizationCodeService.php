<?php

namespace App\Services;

use App\Models\APIClientToken;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class AuthorizationCodeService
{
    /**
     * The number of seconds a code can be exchanged for.
     *
     * @var int
     */
    private const int CODE_LIFETIME_SECONDS = 2 * 60;

    /**
     * Whether the given value is a SHA-256 challenge in base64url.
     *
     * @param mixed $codeChallenge
     *
     * @return bool
     */
    public function isCodeChallenge(mixed $codeChallenge): bool
    {
        return is_string($codeChallenge) && preg_match('/\A[A-Za-z0-9_-]{43}\z/', $codeChallenge) === 1;
    }

    /**
     * Returns a code that signs the client in to the given account once.
     *
     * @param User           $user
     * @param APIClientToken $client
     * @param string         $codeChallenge
     *
     * @return string
     */
    public function issueCode(User $user, APIClientToken $client, string $codeChallenge): string
    {
        $code = Str::random(64);

        Cache::put($this->cacheKey($code), [
            'user_id' => $user->id,
            'client_id' => $client->identifier,
            'code_challenge' => $codeChallenge,
        ], now()->addSeconds(self::CODE_LIFETIME_SECONDS));

        return $code;
    }

    /**
     * Returns the ID of the user a code belongs to, and uses the code up.
     *
     * @param string      $code
     * @param string      $codeVerifier
     * @param string|null $clientID
     *
     * @return int|null
     */
    public function redeemCode(string $code, string $codeVerifier, ?string $clientID): ?int
    {
        $cacheKey = $this->cacheKey($code);
        $authorization = Cache::get($cacheKey);

        if ($authorization === null || !Cache::add($cacheKey . ':used', true, now()->addSeconds(self::CODE_LIFETIME_SECONDS))) {
            return null;
        }

        Cache::forget($cacheKey);

        $codeChallenge = rtrim(strtr(base64_encode(hash('sha256', $codeVerifier, true)), '+/', '-_'), '=');

        if ($authorization['client_id'] !== $clientID || !hash_equals($authorization['code_challenge'], $codeChallenge)) {
            return null;
        }

        return $authorization['user_id'];
    }

    /**
     * Returns the cache key of the given code.
     *
     * @param string $code
     *
     * @return string
     */
    private function cacheKey(string $code): string
    {
        return 'authorization-code:' . hash('sha256', $code);
    }
}
