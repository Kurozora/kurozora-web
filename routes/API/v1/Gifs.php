<?php

use App\Http\Controllers\API\v1\GifController;

Route::prefix('gifs')
    ->name('.gifs')
    ->middleware(['throttle:api.gifs', 'auth.kurozora'])
    ->group(function () {
        Route::get('/', [GifController::class, 'search'])
            ->name('.search');

        Route::get('/trending', [GifController::class, 'trending'])
            ->name('.trending');

        Route::get('/categories', [GifController::class, 'categories'])
            ->name('.categories');

        Route::get('/favorites', [GifController::class, 'favorites'])
            ->name('.favorites');

        Route::post('/favorites', [GifController::class, 'favorite'])
            ->name('.favorite');
    });
