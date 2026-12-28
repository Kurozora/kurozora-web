<?php

namespace App\Services\GifProviders;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class KlipyGifProvider extends GifProvider
{
    /**
     * Search Klipy for GIFs matching the given query.
     *
     * @param string $query The search query.
     * @param int    $limit The maximum number of results to return.
     * @param int    $page  The page of results to return.
     *
     * @return array<int, array{id: string, url: string, previewUrl: string, description: string}>
     */
    public function search(string $query, int $limit, int $page = 1): array
    {
        return $this->request('search', $limit, $page, ['q' => $query]);
    }

    /**
     * Returns Klipy's trending GIFs.
     *
     * @param int $limit The maximum number of results to return.
     * @param int $page  The page of results to return.
     *
     * @return array<int, array{id: string, url: string, previewUrl: string, description: string}>
     */
    public function trending(int $limit, int $page = 1): array
    {
        return $this->request('trending', $limit, $page);
    }

    /**
     * Requests a Klipy GIF endpoint and maps its results.
     *
     * @param string $action The Klipy action (search or trending).
     * @param int    $limit  The maximum number of results to return.
     * @param int    $page   The page of results to return.
     * @param array  $query  Extra query parameters for the request.
     *
     * @return array<int, array{id: string, url: string, previewUrl: string, description: string}>
     */
    protected function request(string $action, int $limit, int $page, array $query = []): array
    {
        $key = config('services.klipy.key');

        if (empty($key)) {
            return [];
        }

        $response = Http::timeout(5)->get("https://api.klipy.com/api/v1/{$key}/gifs/{$action}", array_merge($query, [
            'per_page' => $limit,
            'page' => $page,
            'customer_id' => 'kurozora',
            'content_filter' => 'medium',
        ]));

        if (!$response->successful()) {
            throw new RuntimeException('Klipy request to ' . $action . ' failed with status ' . $response->status());
        }

        $items = $response->json('data.data') ?? $response->json('data') ?? [];

        return collect($items)
            ->map(fn (array $item) => $this->mapItem($item))
            ->filter(fn (?array $item) => $item !== null)
            ->values()
            ->all();
    }

    /**
     * Maps a Klipy result item to the provider's common shape.
     *
     * @param array $item The raw result item.
     *
     * @return array|null The mapped item.
     */
    protected function mapItem(array $item): ?array
    {
        $full = $this->mediaUrl($item, ['md', 'hd', 'sm', 'xs']);
        $preview = $this->mediaUrl($item, ['xs', 'sm', 'md', 'hd']) ?? $full;

        if ($full === null) {
            return null;
        }

        return [
            'id' => (string) ($item['id'] ?? Str::uuid7()),
            'url' => $full,
            'previewUrl' => $preview,
            'description' => $item['title'] ?? '',
        ];
    }

    /**
     * Reads a GIF URL from either the tiered or flat Klipy file shape.
     *
     * @param array $item  The raw result item.
     * @param array $tiers The size tiers to try, in order.
     *
     * @return string|null The GIF URL.
     */
    protected function mediaUrl(array $item, array $tiers): ?string
    {
        foreach ($tiers as $tier) {
            $url = $item['file'][$tier]['gif']['url'] ?? null;

            if ($url !== null) {
                return $url;
            }
        }

        return $item['files']['gif']['url'] ?? null;
    }
}
