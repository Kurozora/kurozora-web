<?php

use App\Http\Controllers\API\v1\ToolController;

Route::prefix('/tools')
    ->name('.tools')
    ->middleware('cache.headers:private;max_age=3600;etag')
    ->group(function () {
        Route::get('/', [ToolController::class, 'index'])
            ->middleware('auth.kurozora:optional')
            ->name('.index');

        Route::prefix('{tool}')
            ->group(function () {
                Route::get('/', [ToolController::class, 'details'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.details');
            });
    });
