<?php

use App\Http\Controllers\API\v1\PlayerController;
use App\Http\Controllers\API\v1\PlayerEditingController;

Route::prefix('/players')
    ->name('.players')
    ->middleware('cache.headers:private;no_cache;etag')
    ->group(function () {
        Route::get('/', [PlayerController::class, 'index'])
            ->name('.index');

        Route::prefix('{player}')
            ->group(function () {
                Route::lookupEditing(PlayerEditingController::class);
            });
    });
