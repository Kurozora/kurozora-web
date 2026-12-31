<?php

use App\Http\Controllers\Web\EntryEditController;
use App\Http\Controllers\Web\ReviewController;
use App\Http\Controllers\Web\SectionController;
use App\Http\Controllers\Web\StudioController;
use App\Http\Controllers\Web\TitleHistoryController;
use App\Http\Controllers\Web\TitleLockController;

Route::prefix('/studios')
    ->name('studios')
    ->group(function () {
        Route::get('/', [StudioController::class, 'index'])
            ->name('.index');

        Route::get('/random', [StudioController::class, 'random'])
            ->name('.random');

        Route::prefix('{studio}')
            ->group(function () {
                Route::get('/', [StudioController::class, 'show'])
                    ->name('.details');

                Route::get('/sections/{section}', [SectionController::class, 'studio'])
                    ->where('section', 'anime|manga|games|live-action|reviews')
                    ->middleware('auth')
                    ->name('.section');

                Route::get('/edit', [EntryEditController::class, 'studio'])
                    ->middleware(['auth', 'can:contribute'])
                    ->withTrashed()
                    ->name('.edit');

                Route::get('/history', [TitleHistoryController::class, 'studio'])
                    ->middleware(['auth', 'can:edit-catalog'])
                    ->withTrashed()
                    ->name('.history');

                Route::get('/locks', [TitleLockController::class, 'studio'])
                    ->middleware(['auth', 'can:edit-catalog'])
                    ->name('.locks');

                Route::get('/anime', [StudioController::class, 'anime'])
                    ->name('.anime');

                Route::get('/games', [StudioController::class, 'games'])
                    ->name('.games');

                Route::get('/live-action', [StudioController::class, 'liveAction'])
                    ->name('.live-action');

                Route::get('/manga', [StudioController::class, 'manga'])
                    ->name('.manga');

                Route::get('/reviews', [ReviewController::class, 'studio'])
                    ->name('.reviews');
            });
    });
