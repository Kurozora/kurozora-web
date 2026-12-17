<?php

use App\Http\Controllers\Web\EntryEditController;
use App\Http\Controllers\Web\TitleHistoryController;
use App\Http\Controllers\Web\TitleLockController;

Route::prefix('/staff-roles/{staffRole}')
    ->name('staff-roles')
    ->middleware(['auth', 'can:edit-catalog'])
    ->group(function () {
        Route::get('/edit', [EntryEditController::class, 'staffRole'])
            ->name('.edit');

        Route::get('/history', [TitleHistoryController::class, 'staffRole'])
            ->name('.history');

        Route::get('/locks', [TitleLockController::class, 'staffRole'])
            ->name('.locks');
    });
