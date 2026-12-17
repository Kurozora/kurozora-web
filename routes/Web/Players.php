<?php

use App\Http\Controllers\Web\EntryEditController;
use App\Http\Controllers\Web\TitleHistoryController;
use App\Http\Controllers\Web\TitleLockController;

Route::prefix('/players/{player}')
    ->name('players')
    ->middleware(['auth', 'can:manage-providers'])
    ->group(function () {
        Route::get('/edit', [EntryEditController::class, 'player'])
            ->withTrashed()
            ->name('.edit');

        Route::get('/history', [TitleHistoryController::class, 'player'])
            ->withTrashed()
            ->name('.history');

        Route::get('/locks', [TitleLockController::class, 'player'])
            ->name('.locks');
    });
