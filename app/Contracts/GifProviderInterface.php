<?php

namespace App\Contracts;

interface GifProviderInterface
{
    /**
     * Get the unique key for the provider.
     *
     * @return string The unique key for the provider.
     */
    public function key(): string;

    /**
     * Search the provider for GIFs matching the given query.
     *
     * @param string $query The search query.
     * @param int    $limit The maximum number of results to return.
     *
     * @return array<int, array{id: string, url: string, previewUrl: string, description: string}>
     */
    public function search(string $query, int $limit): array;
}
