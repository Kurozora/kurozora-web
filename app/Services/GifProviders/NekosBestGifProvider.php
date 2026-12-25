<?php

namespace App\Services\GifProviders;

use App\Support\GifProxyUrl;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class NekosBestGifProvider extends GifProvider
{
    /**
     * The base URL of the nekos.best API.
     *
     * @var string
     */
    protected string $baseUrl = 'https://nekos.best/api/v2';

    /**
     * Search nekos.best for GIFs matching the given query.
     *
     * @param string $query The search query.
     * @param int    $limit The maximum number of results to return.
     * @param int    $page  The page of results to return.
     *
     * @return array<int, array{id: string, url: string, previewUrl: string, description: string}>
     */
    public function search(string $query, int $limit, int $page = 1): array
    {
        $category = $this->matchCategory($query);

        $response = $category !== null
            ? $this->request('/' . $category, ['amount' => $limit])
            : $this->request('/search', ['query' => $query, 'type' => 2, 'amount' => $limit]);

        return collect($response->json('results', []))
            ->map(fn (array $result) => [
                'id' => (string) Str::uuid7(),
                'url' => $result['url'],
                'previewUrl' => GifProxyUrl::build($result['url']),
                'description' => $result['anime_name'] ?? '',
            ])
            ->all();
    }

    /**
     * Returns the GIF category matching the query.
     *
     * @param string $query The search query.
     *
     * @return string|null The matching category.
     */
    protected function matchCategory(string $query): ?string
    {
        $categories = $this->gifCategories();
        $normalized = Str::lower(trim($query));

        return in_array($normalized, $categories, true) ? $normalized : null;
    }

    /**
     * Returns the categories that produce GIFs.
     *
     * @return array
     */
    protected function gifCategories(): array
    {
        return Cache::remember('gif-providers:nekos-best:categories', now()->addDay(), function () {
            $response = $this->request('/endpoints');

            return collect($response->json())
                ->filter(fn (array $endpoint) => ($endpoint['format'] ?? null) === 'gif')
                ->keys()
                ->all();
        });
    }

    /**
     * Sends a request to the nekos.best API.
     *
     * @param string $path  The path to request.
     * @param array  $query The query parameters.
     *
     * @return \Illuminate\Http\Client\Response
     */
    protected function request(string $path, array $query = [])
    {
        $response = Http::timeout(5)
            ->withUserAgent(config('services.nekos_best.user_agent'))
            ->get($this->baseUrl . $path, $query);

        if (!$response->successful()) {
            throw new RuntimeException('nekos.best request to ' . $path . ' failed with status ' . $response->status());
        }

        return $response;
    }
}
