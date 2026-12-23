<?php

use App\Http\Controllers\API\v1\SiteStatsController;

Route::prefix('/stats')
    ->name('.stats')
    ->middleware(['auth.kurozora:optional', 'cache.headers:private;no_cache;etag'])
    ->group(function () {
        Route::get('/', [SiteStatsController::class, 'index'])
            ->name('.index');

        Route::get('/online', [SiteStatsController::class, 'online'])
            ->middleware('auth.kurozora')
            ->name('.online');

        Route::post('/root-certificates/refresh', [SiteStatsController::class, 'refreshRootCertificates'])
            ->middleware('auth.kurozora')
            ->name('.root-certificates.refresh');
    });
