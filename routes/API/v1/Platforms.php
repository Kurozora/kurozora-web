<?php

use App\Http\Controllers\API\v1\PlatformController;
use App\Http\Controllers\API\v1\PlatformEditingController;

Route::prefix('/platforms')
    ->name('.platforms')
    ->middleware('cache.headers:private;no_cache;etag')
    ->group(function () {
        Route::get('/', [PlatformController::class, 'index'])
            ->middleware('auth.kurozora:optional')
            ->name('.index');

        Route::get('/random', [PlatformController::class, 'random'])
            ->middleware('auth.kurozora:optional')
            ->name('.random');

        Route::prefix('{platform}')
            ->group(function () {
                Route::get('/', [PlatformController::class, 'details'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.details');

                Route::get('/games', [PlatformController::class, 'games'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.games');
            });
    });

Route::prefix('/platforms/{platform}')
    ->name('.platforms')
    ->middleware('cache.headers:private;no_cache;etag')
    ->group(function () {
        Route::lookupEditing(PlatformEditingController::class);
    });
