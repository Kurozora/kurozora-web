<?php

namespace App\Services;

use Firebase\JWT\JWT;
use Illuminate\Support\Facades\Cache;

class AppleMapsService
{
    /**
     * The cache key for the MapKit JS token.
     *
     * @var string
     */
    protected string $cacheKey = 'apple-maps.token';

    /**
     * Whether MapKit JS tokens can be minted.
     *
     * @return bool
     */
    public function isConfigured(): bool
    {
        return filled(config('services.apple.private_key'))
            && filled(config('services.apple.key_id'))
            && filled(config('services.apple.team_id'));
    }

    /**
     * Returns a MapKit JS token for the site's domain and its expiry timestamp.
     *
     * @return array{token: string, expiresAt: int}
     */
    public function token(): array
    {
        $ttl = (int) config('services.apple.maps.token_ttl');

        return Cache::remember($this->cacheKey, intdiv($ttl, 2), fn(): array => $this->mint($ttl));
    }

    /**
     * Mints a fresh MapKit JS token valid for the given lifetime in seconds.
     *
     * @param int $ttl
     *
     * @return array{token: string, expiresAt: int}
     */
    protected function mint(int $ttl): array
    {
        $issuedAt = time();
        $expiresAt = $issuedAt + $ttl;

        $token = JWT::encode([
            'iss' => config('services.apple.team_id'),
            'iat' => $issuedAt,
            'exp' => $expiresAt,
            'origin' => parse_url(config('app.url'), PHP_URL_HOST),
            'scope' => 'mapkit_js',
        ], config('services.apple.private_key'), 'ES256', config('services.apple.key_id'));

        return ['token' => $token, 'expiresAt' => $expiresAt];
    }
}
