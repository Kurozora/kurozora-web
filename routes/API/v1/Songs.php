<?php

use App\Http\Controllers\API\v1\SongController;
use App\Http\Controllers\API\v1\SongEditingController;

Route::prefix('/songs')
    ->name('.songs')
    ->middleware('cache.headers:private;no_cache;etag')
    ->group(function () {
        Route::get('/', [SongController::class, 'index'])
            ->middleware('auth.kurozora:optional')
            ->name('.index');

        Route::prefix('{song}')
            ->group(function () {
                Route::lookupEditing(SongEditingController::class);

                Route::get('/', [SongController::class, 'view'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.view');

                Route::get('/anime', [SongController::class, 'anime'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.anime');

                Route::get('/games', [SongController::class, 'games'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.games');

                Route::prefix('rate')
                    ->middleware(['auth.kurozora', 'user.not-timed-out'])
                    ->group(function () {
                        Route::post('/', [SongController::class, 'rate'])
                            ->name('.rate');

                        Route::delete('/', [SongController::class, 'deleteRating'])
                            ->name('.delete-rating');
                    });

                Route::get('/reviews', [SongController::class, 'reviews'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.reviews');

                Route::get('/lyrics', [SongController::class, 'lyrics'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.lyrics');

                Route::post('/apple-music-id', [SongController::class, 'updateAppleMusicID'])
                    ->middleware(['auth.kurozora', 'can:administer'])
                    ->name('.apple-music-id');
            });
    });
