<?php

use App\Http\Controllers\Web\EntryEditController;
use App\Http\Controllers\Web\TitleHistoryController;
use App\Http\Controllers\Web\TitleLockController;

Route::prefix('/franchises/{franchise}')
    ->name('franchises')
    ->group(function () {
        Route::get('/edit', [EntryEditController::class, 'franchise'])
            ->middleware(['auth', 'can:contribute'])
            ->withTrashed()
            ->name('.edit');

        Route::get('/history', [TitleHistoryController::class, 'franchise'])
            ->middleware(['auth', 'can:edit-catalog'])
            ->withTrashed()
            ->name('.history');

        Route::get('/locks', [TitleLockController::class, 'franchise'])
            ->middleware(['auth', 'can:edit-catalog'])
            ->name('.locks');
    });
