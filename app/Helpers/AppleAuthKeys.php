<?php

namespace App\Helpers;

use Exception;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class AppleAuthKeys
{
    private const string KEYS_ENDPOINT_URL = 'https://appleid.apple.com/auth/keys';
    private const string KEYS_CACHE_KEY = 'apple_auth_jwks';
    private const int|float CACHE_FOR_SECONDS = 24 * 60 * 60;

    private function __construct() { }

    /**
     * Returns Apple's public keys as a JSON Web Key set.
     *
     * @return array
     */
    static function get(): array
    {
        try {
            $jwks = Cache::remember(self::KEYS_CACHE_KEY, self::CACHE_FOR_SECONDS, function () {
                return Http::get(self::KEYS_ENDPOINT_URL)
                    ->throw()
                    ->json();
            });
        } catch (Exception $exception) {
            return [];
        }

        return is_array($jwks) ? $jwks : [];
    }

    /**
     * Returns whether the Apple auth keys are cached.
     *
     * @return bool
     */
    static function areCached(): bool
    {
        return Cache::has(self::KEYS_CACHE_KEY);
    }
}
