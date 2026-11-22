<?php

use App\Http\Controllers\API\v1\MeController;
use App\Http\Controllers\API\v1\UserWatchedEpisodeController;

Route::prefix('/episodes')
    ->middleware('auth.kurozora')
    ->name('.episodes')
    ->group(function () {
        Route::get('/up-next', [MeController::class, 'upNextEpisodes'])
            ->name('.up-next');

        Route::get('/watched', [MeController::class, 'watchedEpisodes'])
            ->name('.watched');

        Route::post('/watched', [UserWatchedEpisodeController::class, 'watched'])
            ->name('.watched.update');

        Route::prefix('/viewings')
            ->name('.viewings')
            ->group(function () {
                Route::get('/', [UserWatchedEpisodeController::class, 'index'])
                    ->name('.index');

                Route::post('/', [UserWatchedEpisodeController::class, 'create'])
                    ->name('.create');

                Route::post('/update', [UserWatchedEpisodeController::class, 'update'])
                    ->name('.update');

                Route::post('/delete', [UserWatchedEpisodeController::class, 'delete'])
                    ->name('.delete');
            });
    });
