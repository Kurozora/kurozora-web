<?php

use App\Http\Controllers\API\v1\SearchController;

Route::prefix('/search')
    ->name('.search')
    ->middleware('throttle:api.search')
    ->group(function () {
        Route::get('/', [SearchController::class, 'index'])
            ->middleware('auth.kurozora:optional')
            ->name('.index');

        Route::get('/suggestions', [SearchController::class, 'suggestions'])
            ->middleware('auth.kurozora:optional')
            ->name('.suggestions');

        Route::get('/discover', [SearchController::class, 'discover'])
            ->middleware('auth.kurozora:optional')
            ->name('.discover');

        Route::get('/phrases', [SearchController::class, 'phrases'])
            ->middleware('auth.kurozora:optional')
            ->name('.phrases');

        Route::get('/filters', [SearchController::class, 'filters'])
            ->middleware('auth.kurozora:optional')
            ->name('.filters');
    });
