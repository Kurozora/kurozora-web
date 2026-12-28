<?php

use App\Services\GifProviders\GifukaiGifProvider;
use App\Services\GifProviders\NekosBestGifProvider;

return [

    /*
    |--------------------------------------------------------------------------
    | GIF Search Providers
    |--------------------------------------------------------------------------
    |
    | The providers of anime GIFs asked on every search.
    |
    */

    'providers' => [
        NekosBestGifProvider::class,
        GifukaiGifProvider::class,
    ],

];
