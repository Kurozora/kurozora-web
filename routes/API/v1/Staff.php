<?php

use App\Http\Controllers\API\v1\SuggestionController;

Route::prefix('/staff')
    ->name('.staff')
    ->middleware(['cache.headers:private;no_cache;etag', 'auth.kurozora', 'can:edit-catalog'])
    ->group(function () {
        Route::prefix('/suggestions')
            ->name('.suggestions')
            ->group(function () {
                Route::get('/', [SuggestionController::class, 'index'])
                    ->name('.index');

                Route::prefix('{contributionChange}')
                    ->middleware('user.not-timed-out')
                    ->group(function () {
                        Route::post('/accept', [SuggestionController::class, 'accept'])
                            ->name('.accept');

                        Route::post('/dismiss', [SuggestionController::class, 'dismiss'])
                            ->name('.dismiss');
                    });
            });
    });
