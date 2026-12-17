<?php

use App\Http\Controllers\Web\EntryEditController;
use App\Http\Controllers\Web\TitleHistoryController;
use App\Http\Controllers\Web\TitleLockController;

Route::prefix('/tags/{tag}')
    ->name('tags')
    ->group(function () {
        Route::get('/edit', [EntryEditController::class, 'tag'])
            ->middleware(['auth', 'can:contribute'])
            ->withTrashed()
            ->name('.edit');

        Route::get('/history', [TitleHistoryController::class, 'tag'])
            ->middleware(['auth', 'can:edit-catalog'])
            ->withTrashed()
            ->name('.history');

        Route::get('/locks', [TitleLockController::class, 'tag'])
            ->middleware(['auth', 'can:edit-catalog'])
            ->name('.locks');
    });
