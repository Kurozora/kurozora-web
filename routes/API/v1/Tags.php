<?php

use App\Http\Controllers\API\v1\TagController;
use App\Http\Controllers\API\v1\TagEditingController;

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

Route::prefix('/tags/{tag}')
    ->name('.tags')
    ->middleware('cache.headers:private;no_cache;etag')
    ->group(function () {
        Route::lookupEditing(TagEditingController::class);
    });
