<?php

use App\Http\Controllers\API\v1\LanguageController;
use App\Http\Controllers\API\v1\LanguageEditingController;

Route::prefix('/languages')
    ->name('.languages')
    ->middleware('cache.headers:private;max_age=3600;etag')
    ->group(function () {
        Route::get('/', [LanguageController::class, 'index'])
            ->name('.index');

        Route::prefix('{language}')
            ->group(function () {
                Route::get('/', [LanguageController::class, 'details'])
                    ->name('.details');
            });
    });

Route::prefix('/languages/{language}')
    ->name('.languages')
    ->middleware('cache.headers:private;no_cache;etag')
    ->group(function () {
        Route::lookupEditing(LanguageEditingController::class);
    });
