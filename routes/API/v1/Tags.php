<?php

use App\Http\Controllers\API\v1\TagController;

Route::prefix('/tags')
    ->name('.tags')
    ->middleware('cache.headers:private;max_age=3600;etag')
    ->group(function () {
        Route::get('/', [TagController::class, 'index'])
            ->middleware('auth.kurozora:optional')
            ->name('.index');

        Route::prefix('{tag}')
            ->group(function () {
                Route::get('/', [TagController::class, 'details'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.details');
            });
    });
