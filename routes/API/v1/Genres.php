<?php

use App\Http\Controllers\API\v1\GenreController;
use App\Http\Controllers\API\v1\GenreEditingController;

Route::prefix('/genres')
    ->name('.genres')
    ->middleware('cache.headers:private;max_age=3600;etag')
    ->group(function () {
        Route::get('/', [GenreController::class, 'index'])
            ->middleware('auth.kurozora:optional')
            ->name('.index');

        Route::prefix('{genre}')
            ->group(function () {
                Route::get('/', [GenreController::class, 'details'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.details');
            });
    });

Route::prefix('/genres/{genre}')
    ->name('.genres')
    ->middleware('cache.headers:private;no_cache;etag')
    ->group(function () {
        Route::lookupEditing(GenreEditingController::class);
    });
