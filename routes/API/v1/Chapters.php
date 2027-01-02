<?php

use App\Http\Controllers\API\v1\MangaCatalogController;
use App\Http\Controllers\API\v1\UserReadingController;

Route::prefix('/chapters')
    ->name('.chapters')
    ->middleware('cache.headers:private;no_cache;etag')
    ->group(function () {
        Route::prefix('{chapter}')
            ->group(function () {
                Route::get('/', [MangaCatalogController::class, 'chapter'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.details');

                Route::post('/page', [UserReadingController::class, 'chapterPage'])
                    ->middleware('auth.kurozora')
                    ->name('.page');

                Route::post('/readings', [UserReadingController::class, 'chapterReadings'])
                    ->middleware('auth.kurozora')
                    ->name('.readings');
            });
    });
