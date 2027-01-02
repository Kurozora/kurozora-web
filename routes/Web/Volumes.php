<?php

use App\Http\Controllers\Web\EntryEditController;
use App\Http\Controllers\Web\MangaVolumeController;
use App\Http\Controllers\Web\TitleHistoryController;
use App\Http\Controllers\Web\TitleLockController;

Route::prefix('/volumes')
    ->name('volumes')
    ->group(function () {
        Route::prefix('{volume}')
            ->group(function () {
                Route::get('/', [MangaVolumeController::class, 'show'])
                    ->name('.details');

                Route::get('/edit', [EntryEditController::class, 'volume'])
                    ->middleware(['auth', 'can:contribute'])
                    ->withTrashed()
                    ->name('.edit');

                Route::get('/history', [TitleHistoryController::class, 'volume'])
                    ->middleware(['auth', 'can:edit-catalog'])
                    ->withTrashed()
                    ->name('.history');

                Route::get('/locks', [TitleLockController::class, 'volume'])
                    ->middleware(['auth', 'can:edit-catalog'])
                    ->name('.locks');

                Route::get('/chapters/new', [EntryEditController::class, 'createChapter'])
                    ->middleware(['auth', 'can:contribute'])
                    ->name('.chapters.create');
            });
    });
