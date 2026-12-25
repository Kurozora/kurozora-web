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
}
