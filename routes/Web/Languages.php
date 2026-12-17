<?php

use App\Http\Controllers\Web\EntryEditController;
use App\Http\Controllers\Web\TitleHistoryController;
use App\Http\Controllers\Web\TitleLockController;

Route::prefix('/languages/{language}')
    ->name('languages')
    ->middleware(['auth', 'can:edit-catalog'])
    ->group(function () {
        Route::get('/edit', [EntryEditController::class, 'language'])
            ->name('.edit');

        Route::get('/history', [TitleHistoryController::class, 'language'])
            ->name('.history');

        Route::get('/locks', [TitleLockController::class, 'language'])
            ->name('.locks');
    });
