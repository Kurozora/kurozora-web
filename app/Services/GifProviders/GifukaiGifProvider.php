<?php

namespace App\Services\GifProviders;

use App\Support\GifProxyUrl;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class GifukaiGifProvider extends GifProvider
{
    /**
     * The base URL of the gifukai API.
     *
     * @var string
     */
    protected string $baseUrl = 'https://api.gifukai.com/v1';

    /**
     * Search gifukai for GIFs matching the given query.
     *
     * @param string $query The search query.
     * @param int    $limit The maximum number of results to return.
     * @param int    $page  The page of results to return.
     *
     * @return array<int, array{id: string, url: string, previewUrl: string, description: string}>
     */
    public function search(string $query, int $limit, int $page = 1): array
    {
        $action = $this->matchAction($query);

        if ($action === null) {
            return [];
        }

        $results = [];
        $seenFilenames = [];
        $attempts = 0;

        while (count($results) < $limit && $attempts < $limit * 2) {
            $attempts++;
            $response = Http::timeout(5)->get($this->baseUrl . '/' . $action);

            if ($response->status() === 404) {
                break;
            }

            if (!$response->successful()) {
                throw new RuntimeException('gifukai request for action ' . $action . ' failed with status ' . $response->status());
            }

            $result = $response->json();
            $filename = $result['filename'] ?? null;

            if ($filename === null || in_array($filename, $seenFilenames, true)) {
                continue;
            }

            $seenFilenames[] = $filename;
            $results[] = [
                'id' => $filename,
                'url' => $result['url'],
                'previewUrl' => GifProxyUrl::build($result['url']),
                'description' => $result['anime'] ?? '',
            ];
        }

        return $results;
    }

    /**
     * Returns the action matching the query.
     *
     * @param string $query The search query.
     *
     * @return string|null The matching action.
     */
    protected function matchAction(string $query): ?string
    {
        $normalized = Str::lower(trim($query));

        return $this->actionAliases()[$normalized] ?? null;
    }

    /**
     * Returns every alias mapped to its canonical action.
     *
     * @return array
     */
    protected function actionAliases(): array
    {
        return Cache::remember('gif-providers:gifukai:actions', now()->addDay(), function () {
            $response = Http::timeout(5)->get($this->baseUrl . '/actions');

            if (!$response->successful()) {
                throw new RuntimeException('gifukai actions request failed with status ' . $response->status());
            }

            $aliases = [];

            foreach ($response->json('actions', []) as $action => $details) {
                $aliases[$action] = $action;

                foreach ($details['aliases'] ?? [] as $alias) {
                    $aliases[$alias['alias']] = $action;
                }
            }

            return $aliases;
        });
    }
}
