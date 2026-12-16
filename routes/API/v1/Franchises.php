<?php

use App\Http\Controllers\API\v1\FranchiseController;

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
