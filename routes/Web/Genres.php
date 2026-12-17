<?php

use App\Http\Controllers\Web\EntryEditController;
use App\Http\Controllers\Web\GenreController;
use App\Http\Controllers\Web\TitleHistoryController;
use App\Http\Controllers\Web\TitleLockController;

Route::prefix('/genres')
    ->name('genres')
    ->group(function () {
        Route::get('/', [GenreController::class, 'index'])
            ->name('.index');

        Route::prefix('{genre}')
            ->group(function () {
                Route::get('/', [GenreController::class, 'show'])
                    ->name('.details');

                Route::get('/edit', [EntryEditController::class, 'genre'])
                    ->middleware(['auth', 'can:edit-catalog'])
                    ->withTrashed()
                    ->name('.edit');

                Route::get('/history', [TitleHistoryController::class, 'genre'])
                    ->middleware(['auth', 'can:edit-catalog'])
                    ->withTrashed()
                    ->name('.history');

                Route::get('/locks', [TitleLockController::class, 'genre'])
                    ->middleware(['auth', 'can:edit-catalog'])
                    ->name('.locks');
            });
    });
