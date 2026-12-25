<?php

namespace App\Services;

use App\Contracts\GifProviderInterface;
use Throwable;

class GifSearchService
{
    /**
     * The ordered providers, last is the fallback.
     *
     * @var array<int, GifProviderInterface>
     */
    protected array $providers;

    /**
     * Create a new GifSearchService instance.
     */
    public function __construct()
    {
        $this->providers = collect(config('gifs.providers', []))
            ->map(fn (string $providerClass) => app($providerClass))
            ->all();
    }

    /**
     * Searches every configured provider for GIFs matching the given query.
     *
     * @param string $query The search query.
     * @param int    $limit The maximum number of results to return.
     * @param int    $page  The page of results to return.
     *
     * @return array<int, array{id: string, url: string, previewUrl: string, description: string}>
     */
    public function search(string $query, int $limit = 20, int $page = 1): array
    {
        $primaryProviders = array_slice($this->providers, 0, -1);
        $fallbackProvider = $this->providers === [] ? null : end($this->providers);
        $perProviderLimit = (int) ceil($limit / max(count($primaryProviders), 1));

        $results = [];
        $anyPrimarySucceeded = false;

        foreach ($primaryProviders as $provider) {
            try {
                $results = array_merge($results, $provider->search($query, $perProviderLimit, $page));
                $anyPrimarySucceeded = true;
            } catch (Throwable $exception) {
                report($exception);
            }
        }

        if (!$anyPrimarySucceeded && $fallbackProvider !== null) {
            try {
                $results = $fallbackProvider->search($query, $limit, $page);
            } catch (Throwable $exception) {
                report($exception);
            }
        }

        return array_slice($results, 0, $limit);
    }

    /**
     * Returns trending GIFs from every configured provider that supports it.
     *
     * @param int $limit The maximum number of results to return.
     * @param int $page  The page of results to return.
     *
     * @return array<int, array{id: string, url: string, previewUrl: string, description: string}>
     */
    public function trending(int $limit = 20, int $page = 1): array
    {
        $results = [];

        foreach ($this->providers as $provider) {
            try {
                $results = array_merge($results, $provider->trending($limit, $page));
            } catch (Throwable $exception) {
                report($exception);
            }
        }

        return array_slice($results, 0, $limit);
    }
}
