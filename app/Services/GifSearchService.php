<?php

namespace App\Services;

use App\Contracts\GifProviderInterface;
use App\Support\GifDimensions;
use Illuminate\Support\Facades\Cache;
use Throwable;

class GifSearchService
{
    /**
     * The categories shown before a search.
     *
     * @var string[]
     */
    const array CATEGORIES = ['wave', 'hug', 'pat', 'kiss', 'dance', 'cry', 'blush', 'laugh'];

    /**
     * The providers to ask for GIFs.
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
     * @return array<int, array{id: string, url: string, previewUrl: string, description: string, width: int|null, height: int|null}>
     */
    public function search(string $query, int $limit = 20, int $page = 1): array
    {
        $perProviderLimit = (int) ceil($limit / max(count($this->providers), 1));
        $results = [];

        foreach ($this->providers as $provider) {
            try {
                $results = array_merge($results, $provider->search($query, $perProviderLimit, $page));
            } catch (Throwable $exception) {
                report($exception);
            }
        }

        return GifDimensions::addTo(array_slice($results, 0, $limit));
    }

    /**
     * Returns trending GIFs from every configured provider that supports it.
     *
     * @param int $limit The maximum number of results to return.
     * @param int $page  The page of results to return.
     *
     * @return array<int, array{id: string, url: string, previewUrl: string, description: string, width: int|null, height: int|null}>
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

        return GifDimensions::addTo(array_slice($results, 0, $limit));
    }

    /**
     * Returns the GIF that stands for trending and for each category.
     *
     * @return array<string, array{id: string, url: string, previewUrl: string, description: string}|null>
     */
    public function thumbnails(): array
    {
        $thumbnails = [
            'trending' => Cache::remember('gif-thumbnails:trending', now()->addMinutes(30), fn () => $this->trending()[0] ?? null),
        ];

        foreach (self::CATEGORIES as $category) {
            $thumbnails[$category] = Cache::remember('gif-thumbnails:' . $category, now()->addMinutes(30), fn () => $this->search($category, 1)[0] ?? null);
        }

        return $thumbnails;
    }
}
