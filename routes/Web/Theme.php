<?php

use App\Http\Controllers\Web\EntryEditController;
use App\Http\Controllers\Web\ThemeController;
use App\Http\Controllers\Web\TitleHistoryController;
use App\Http\Controllers\Web\TitleLockController;

Route::prefix('/themes')
    ->name('themes')
    ->group(function () {
        Route::get('/', [ThemeController::class, 'index'])
            ->name('.index');

        Route::prefix('{theme}')
            ->group(function () {
                Route::get('/', [ThemeController::class, 'show'])
                    ->name('.details');

                Route::get('/edit', [EntryEditController::class, 'theme'])
                    ->middleware(['auth', 'can:edit-catalog'])
                    ->withTrashed()
                    ->name('.edit');

                Route::get('/history', [TitleHistoryController::class, 'theme'])
                    ->middleware(['auth', 'can:edit-catalog'])
                    ->withTrashed()
                    ->name('.history');

                Route::get('/locks', [TitleLockController::class, 'theme'])
                    ->middleware(['auth', 'can:edit-catalog'])
                    ->name('.locks');
            });
    });
