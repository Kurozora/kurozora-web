<?php

use App\Http\Controllers\Web\EntryEditController;
use App\Http\Controllers\Web\SeasonController;
use App\Http\Controllers\Web\TitleHistoryController;
use App\Http\Controllers\Web\TitleLockController;

Route::prefix('/seasons')
    ->name('seasons')
    ->group(function () {
        Route::prefix('{season}')
            ->group(function () {
                Route::get('/edit', [EntryEditController::class, 'season'])
                    ->middleware(['auth', 'can:contribute'])
                    ->withTrashed()
                    ->name('.edit');

                Route::get('/history', [TitleHistoryController::class, 'season'])
                    ->middleware(['auth', 'can:edit-catalog'])
                    ->withTrashed()
                    ->name('.history');

                Route::get('/locks', [TitleLockController::class, 'season'])
                    ->middleware(['auth', 'can:edit-catalog'])
                    ->name('.locks');

                Route::get('/episodes/new', [EntryEditController::class, 'createEpisode'])
                    ->middleware(['auth', 'can:contribute'])
                    ->name('.episodes.create');

                Route::get('/episodes', [SeasonController::class, 'episodes'])
                    ->name('.episodes');

                Route::get('/episodes/random', [SeasonController::class, 'randomEpisode'])
                    ->name('.episodes.random');
            });
    });
