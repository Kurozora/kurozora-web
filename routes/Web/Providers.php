<?php

use App\Http\Controllers\Web\EntryEditController;
use App\Http\Controllers\Web\TitleHistoryController;
use App\Http\Controllers\Web\TitleLockController;

Route::prefix('/providers/{providerSlug}')
    ->name('providers')
    ->middleware(['auth', 'can:manage-providers'])
    ->group(function () {
        Route::get('/edit', [EntryEditController::class, 'provider'])
            ->name('.edit');

        Route::get('/history', [TitleHistoryController::class, 'provider'])
            ->name('.history');

        Route::get('/locks', [TitleLockController::class, 'provider'])
            ->name('.locks');
    });
