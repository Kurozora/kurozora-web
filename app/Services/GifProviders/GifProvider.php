<?php

namespace App\Services\GifProviders;

use App\Contracts\GifProviderInterface;

abstract class GifProvider implements GifProviderInterface
{
    /**
     * Get the unique key for the provider.
     *
     * @return string The unique key for the provider.
     */
    public function key(): string
    {
        return static::class;
    }

    /**
     * Returns the provider's trending GIFs.
     *
     * @param int $limit The maximum number of results to return.
     * @param int $page  The page of results to return.
     *
     * @return array<int, array{id: string, url: string, previewUrl: string, description: string}>
     */
    public function trending(int $limit, int $page = 1): array
    {
        return [];
    }
}
