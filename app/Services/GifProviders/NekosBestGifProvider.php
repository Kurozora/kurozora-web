<?php

namespace App\Services\GifProviders;

use App\Support\GifProxyUrl;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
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

        return array_map($this->mapResult(...), $response->json('results', []));
    }

    /**
     * Returns a mix of reactions that changes twice an hour.
     *
     * @param int $limit The maximum number of results to return.
     * @param int $page  The page of results to return.
     *
     * @return array<int, array{id: string, url: string, previewUrl: string, description: string}>
     */
    public function trending(int $limit, int $page = 1): array
    {
        $categories = collect($this->gifCategories())
            ->sortBy(fn (string $category) => crc32($category . intdiv(now()->timestamp, 1800)))
            ->forPage($page, (int) ceil($limit / 2));

        if ($categories->isEmpty()) {
            return [];
        }

        $gifs = Cache::remember('gif-providers:nekos-best:trending:' . md5($categories->implode(',')), now()->addMinutes(30), function () use ($categories) {
            $responses = Http::pool(fn (Pool $pool) => $categories
                ->map(fn (string $category) => $pool->as($category)
                    ->timeout(5)
                    ->withUserAgent(config('services.nekos_best.user_agent'))
                    ->get($this->baseUrl . '/' . $category, ['amount' => 2]))
                ->all());
            $results = collect($responses)
                ->filter(fn (mixed $response) => $response instanceof Response && $response->successful())
                ->map(fn (Response $response) => $response->json('results', []));

            if ($results->isEmpty()) {
                throw new RuntimeException('nekos.best requests for trending GIFs failed');
            }

            // Every reaction comes up once before any of them repeats.
            return $results->pluck(0)
                ->concat($results->pluck(1))
                ->filter()
                ->map($this->mapResult(...))
                ->values()
                ->all();
        });

        return array_slice($gifs, 0, $limit);
    }

    /**
     * Maps a nekos.best result to the common shape of the providers.
     *
     * @param array $result The raw result.
     *
     * @return array{id: string, url: string, previewUrl: string, description: string, width: int|null, height: int|null}
     */
    protected function mapResult(array $result): array
    {
        return [
            'id' => (string) Str::uuid7(),
            'url' => $result['url'],
            'previewUrl' => GifProxyUrl::build($result['url']),
            'description' => $result['anime_name'] ?? '',
            'width' => $result['dimensions']['width'] ?? null,
            'height' => $result['dimensions']['height'] ?? null,
        ];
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
     * @return Response
     */
    protected function request(string $path, array $query = []): Response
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
