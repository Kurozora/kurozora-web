<?php

use App\Http\Controllers\API\v1\EntryRandomController;
use App\Http\Controllers\API\v1\StudioController;
use App\Http\Controllers\API\v1\StudioEditingController;

Route::prefix('/studios')
    ->name('.studios')
    ->middleware('cache.headers:private;no_cache;etag')
    ->group(function () {
        Route::get('/', [StudioController::class, 'index'])
            ->middleware('auth.kurozora:optional')
            ->name('.index');

        Route::get('/random', [EntryRandomController::class, 'studio'])
            ->middleware('auth.kurozora:optional')
            ->name('.random');

        Route::prefix('{studio}')
            ->group(function () {
                Route::lookupEditing(StudioEditingController::class);

                Route::middleware(['auth.kurozora', 'can:edit-catalog'])
                    ->group(function () {
                        Route::get('/refresh', [StudioEditingController::class, 'refreshSources'])
                            ->name('.refresh.sources');

                        Route::post('/refresh', [StudioEditingController::class, 'refresh'])
                            ->middleware('user.not-timed-out')
                            ->name('.refresh');
                    });

                Route::get('/', [StudioController::class, 'details'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.details');

                Route::get('/predecessors', [StudioController::class, 'predecessors'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.predecessors');

                Route::get('/successors', [StudioController::class, 'successors'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.successors');

                Route::get('/anime', [StudioController::class, 'anime'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.anime');

                Route::get('/literatures', [StudioController::class, 'literatures'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.literatures');

                Route::get('/games', [StudioController::class, 'games'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.games');

                Route::get('/live-action', [StudioController::class, 'liveActions'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.live-action');

                Route::prefix('rate')
                    ->middleware(['auth.kurozora', 'user.not-timed-out'])
                    ->group(function () {
                        Route::post('/', [StudioController::class, 'rate'])
                            ->name('.rate');

                        Route::delete('/', [StudioController::class, 'deleteRating'])
                            ->name('.delete-rating');
                    });

                Route::get('/reviews', [StudioController::class, 'reviews'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.reviews');
            });
    });
