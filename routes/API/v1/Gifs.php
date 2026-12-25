<?php

use App\Http\Controllers\API\v1\GifController;

Route::prefix('gifs')
    ->name('.gifs')
    ->middleware(['throttle:api.gifs', 'auth.kurozora'])
    ->group(function () {
        Route::get('/', [GifController::class, 'search'])
            ->name('.search');
    });
