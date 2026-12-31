<?php

use App\Http\Controllers\Web\EntryEditController;
use App\Http\Controllers\Web\PersonController;
use App\Http\Controllers\Web\ReviewController;
use App\Http\Controllers\Web\SectionController;
use App\Http\Controllers\Web\TitleHistoryController;
use App\Http\Controllers\Web\TitleLockController;

Route::prefix('/people')
    ->name('people')
    ->group(function () {
        Route::get('/', [PersonController::class, 'index'])
            ->name('.index');

        Route::get('/random', [PersonController::class, 'random'])
            ->name('.random');

        Route::prefix('{person}')
            ->group(function () {
                Route::get('/', [PersonController::class, 'show'])
                    ->name('.details');

                Route::get('/sections/{section}', [SectionController::class, 'person'])
                    ->where('section', 'anime|characters|episodes|manga|games|live-action|songs|reviews')
                    ->middleware('auth')
                    ->name('.section');

                Route::get('/anime', [PersonController::class, 'anime'])
                    ->name('.anime');

                Route::get('/characters', [PersonController::class, 'characters'])
                    ->name('.characters');

                Route::get('/edit', [EntryEditController::class, 'person'])
                    ->middleware(['auth', 'can:contribute'])
                    ->withTrashed()
                    ->name('.edit');

                Route::get('/history', [TitleHistoryController::class, 'person'])
                    ->middleware(['auth', 'can:edit-catalog'])
                    ->withTrashed()
                    ->name('.history');

                Route::get('/locks', [TitleLockController::class, 'person'])
                    ->middleware(['auth', 'can:edit-catalog'])
                    ->name('.locks');

                Route::get('/episodes', [PersonController::class, 'episodes'])
                    ->name('.episodes');

                Route::get('/games', [PersonController::class, 'games'])
                    ->name('.games');

                Route::get('/live-action', [PersonController::class, 'liveAction'])
                    ->name('.live-action');

                Route::get('/manga', [PersonController::class, 'manga'])
                    ->name('.manga');

                Route::get('/reviews', [ReviewController::class, 'person'])
                    ->name('.reviews');

                Route::get('/songs', [PersonController::class, 'songs'])
                    ->name('.songs');
            });
    });
