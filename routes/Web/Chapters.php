<?php

use App\Http\Controllers\Web\EntryEditController;
use App\Http\Controllers\Web\TitleHistoryController;
use App\Http\Controllers\Web\TitleLockController;

Route::prefix('/chapters')
    ->name('chapters')
    ->group(function () {
        Route::prefix('{chapter}')
            ->group(function () {
                Route::get('/edit', [EntryEditController::class, 'chapter'])
                    ->middleware(['auth', 'can:contribute'])
                    ->withTrashed()
                    ->name('.edit');

                Route::get('/history', [TitleHistoryController::class, 'chapter'])
                    ->middleware(['auth', 'can:edit-catalog'])
                    ->withTrashed()
                    ->name('.history');

                Route::get('/locks', [TitleLockController::class, 'chapter'])
                    ->middleware(['auth', 'can:edit-catalog'])
                    ->name('.locks');
            });
    });
