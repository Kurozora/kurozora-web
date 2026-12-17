<?php

use App\Http\Controllers\API\v1\ProviderController;
use App\Http\Controllers\API\v1\ProviderEditingController;

Route::prefix('/providers')
    ->name('.providers')
    ->middleware('cache.headers:private;no_cache;etag')
    ->group(function () {
        Route::get('/', [ProviderController::class, 'index'])
            ->name('.index');

        Route::prefix('{provider}')
            ->group(function () {
                Route::lookupEditing(ProviderEditingController::class);
            });
    });
