<?php

use App\Http\Controllers\API\v1\PersonController;

Route::prefix('/people')
    ->name('.people')
    ->middleware('cache.headers:private;no_cache;etag')
    ->group(function () {
        Route::get('/', [PersonController::class, 'index'])
            ->middleware('auth.kurozora:optional')
            ->name('.index');

        Route::prefix('{person}')
            ->group(function () {
                Route::get('/', [PersonController::class, 'details'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.details');

                Route::get('/gallery', [PersonController::class, 'gallery'])
                    ->name('.gallery');

                Route::get('/relationships', [PersonController::class, 'relationships'])
                    ->name('.relationships');

                Route::get('/anime', [PersonController::class, 'anime'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.anime');

                Route::get('/literatures', [PersonController::class, 'literatures'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.literatures');

                Route::get('/games', [PersonController::class, 'games'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.games');

                Route::get('/characters', [PersonController::class, 'characters'])
                    ->name('.characters');

                Route::get('/episodes', [PersonController::class, 'episodes'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.episodes');

                Route::prefix('rate')
                    ->middleware(['auth.kurozora', 'user.not-timed-out'])
                    ->group(function () {
                        Route::post('/', [PersonController::class, 'rate'])
                            ->name('.rate');

                        Route::delete('/', [PersonController::class, 'deleteRating'])
                            ->name('.delete-rating');
                    });

                Route::get('/reviews', [PersonController::class, 'reviews'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.reviews');
            });
    });
