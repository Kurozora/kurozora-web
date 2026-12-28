<?php

namespace App\Services;

use App\Exceptions\AppleMusicUnavailableException;
use Firebase\JWT\JWT;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

class AppleMusicService
{
    /**
     * The cache key for the MusicKit developer token.
     *
     * @var string
     */
    protected string $cacheKey = 'apple-music.developer-token';

    /**
     * Returns the MusicKit developer token and its expiry timestamp.
     *
     * @return array{token: ?string, expiresAt: ?int}
     */
    public function developerToken(): array
    {
        if (blank(config('services.apple.private_key')) || blank(config('services.apple.key_id')) || blank(config('services.apple.team_id'))) {
            return ['token' => null, 'expiresAt' => null];
        }

        try {
            $ttl = (int) config('services.apple.music.token_ttl');

            return Cache::remember($this->cacheKey, intdiv($ttl, 2), fn(): array => $this->mint($ttl));
        } catch (Throwable $exception) {
            report($exception);

            return ['token' => null, 'expiresAt' => null];
        }
    }

    /**
     * Returns the song with the ID in Apple's catalog.
     *
     * @param int      $appleMusicID
     * @param string[] $storefronts The storefronts to look in before the United States and Japan.
     *
     * @return array|null
     * @throws AppleMusicUnavailableException
     */
    public function catalogSong(int $appleMusicID, array $storefronts = []): ?array
    {
        $cacheKey = 'apple-music.catalog-song.' . $appleMusicID;
        $cachedSong = Cache::get($cacheKey);

        if (is_array($cachedSong)) {
            return $cachedSong;
        }

        $token = $this->developerToken()['token'] ?? throw new AppleMusicUnavailableException();
        $storefronts = array_unique([...array_filter($storefronts, fn (mixed $storefront) => is_string($storefront) && preg_match('/^[a-z]{2}$/', $storefront)), 'us', 'jp']);

        foreach ($storefronts as $storefront) {
            try {
                $response = Http::withToken($token)
                    ->acceptJson()
                    ->timeout(5)
                    ->get('https://api.music.apple.com/v1/catalog/' . $storefront . '/songs/' . $appleMusicID);
            } catch (ConnectionException) {
                throw new AppleMusicUnavailableException();
            }

            if ($response->notFound()) {
                continue;
            }

            if (!$response->successful()) {
                throw new AppleMusicUnavailableException();
            }

            $attributes = $response->json('data.0.attributes');

            if (!is_array($attributes)) {
                continue;
            }

            $song = [
                'id' => (string) $appleMusicID,
                'name' => (string) ($attributes['name'] ?? ''),
                'artistName' => (string) ($attributes['artistName'] ?? ''),
                'albumName' => (string) ($attributes['albumName'] ?? ''),
                'durationMs' => isset($attributes['durationInMillis']) ? (int) $attributes['durationInMillis'] : null,
                'storefront' => $storefront,
                'artwork' => isset($attributes['artwork']['url']) ? [
                    'url' => (string) $attributes['artwork']['url'],
                    'colors' => collect($attributes['artwork'])
                        ->only(['bgColor', 'textColor1', 'textColor2', 'textColor3', 'textColor4'])
                        ->map(fn (string $color) => '#' . $color)
                        ->values()
                        ->all(),
                ] : null,
            ];
            Cache::put($cacheKey, $song, now()->addDay());

            return $song;
        }

        return null;
    }

    /**
     * Mints a fresh developer token valid for the given lifetime in seconds.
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
        ], config('services.apple.private_key'), 'ES256', config('services.apple.key_id'));

        return ['token' => $token, 'expiresAt' => $expiresAt];
    }
}
