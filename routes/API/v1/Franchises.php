<?php

use App\Http\Controllers\API\v1\FranchiseController;
use App\Http\Controllers\API\v1\FranchiseEditingController;

Route::prefix('/franchises')
    ->name('.franchises')
    ->middleware('cache.headers:private;max_age=3600;etag')
    ->group(function () {
        Route::get('/', [FranchiseController::class, 'index'])
            ->middleware('auth.kurozora:optional')
            ->name('.index');

        Route::prefix('{franchise}')
            ->group(function () {
                Route::get('/', [FranchiseController::class, 'details'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.details');
            });
    });

Route::prefix('/franchises/{franchise}')
    ->name('.franchises')
    ->middleware('cache.headers:private;no_cache;etag')
    ->group(function () {
        Route::lookupEditing(FranchiseEditingController::class);
    });
