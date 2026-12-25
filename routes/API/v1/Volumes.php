<?php

use App\Http\Controllers\API\v1\MangaCatalogController;
use App\Http\Controllers\API\v1\UserReadingController;

Route::prefix('/volumes')
    ->name('.volumes')
    ->middleware('cache.headers:private;no_cache;etag')
    ->group(function () {
        Route::prefix('{volume}')
            ->group(function () {
                Route::get('/', [MangaCatalogController::class, 'volume'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.details');

                Route::get('/chapters', [MangaCatalogController::class, 'volumeChapters'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.chapters');

                Route::post('/page', [UserReadingController::class, 'volumePage'])
                    ->middleware('auth.kurozora')
                    ->name('.page');
            });
    });
