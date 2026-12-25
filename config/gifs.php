<?php

use App\Services\GifProviders\GifukaiGifProvider;
use App\Services\GifProviders\KlipyGifProvider;
use App\Services\GifProviders\NekosBestGifProvider;

return [

    /*
    |--------------------------------------------------------------------------
    | GIF Search Providers
    |--------------------------------------------------------------------------
    |
    | Every provider but the last is queried on every search, with the last
    | one as the fallback for when the others fail.
    |
    */

    'providers' => [
        NekosBestGifProvider::class,
        GifukaiGifProvider::class,
        KlipyGifProvider::class,
    ],

];
