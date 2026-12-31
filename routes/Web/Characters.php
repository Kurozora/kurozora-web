<?php

use App\Http\Controllers\Web\CharacterController;
use App\Http\Controllers\Web\EntryEditController;
use App\Http\Controllers\Web\ReviewController;
use App\Http\Controllers\Web\SectionController;
use App\Http\Controllers\Web\TitleHistoryController;
use App\Http\Controllers\Web\TitleLockController;

Route::prefix('/characters')
    ->name('characters')
    ->group(function () {
        Route::get('/', [CharacterController::class, 'index'])
            ->name('.index');

        Route::get('/random', [CharacterController::class, 'random'])
            ->name('.random');

        Route::prefix('{character}')
            ->group(function () {
                Route::get('/', [CharacterController::class, 'show'])
                    ->name('.details');

                Route::get('/sections/{section}', [SectionController::class, 'character'])
                    ->where('section', 'anime|episodes|people|manga|games|live-action|songs|reviews')
                    ->middleware('auth')
                    ->name('.section');

                Route::get('/anime', [CharacterController::class, 'anime'])
                    ->name('.anime');

                Route::get('/edit', [EntryEditController::class, 'character'])
                    ->middleware(['auth', 'can:contribute'])
                    ->withTrashed()
                    ->name('.edit');

                Route::get('/history', [TitleHistoryController::class, 'character'])
                    ->middleware(['auth', 'can:edit-catalog'])
                    ->withTrashed()
                    ->name('.history');

                Route::get('/locks', [TitleLockController::class, 'character'])
                    ->middleware(['auth', 'can:edit-catalog'])
                    ->name('.locks');

                Route::get('/episodes', [CharacterController::class, 'episodes'])
                    ->name('.episodes');

                Route::get('/games', [CharacterController::class, 'games'])
                    ->name('.games');

                Route::get('/live-action', [CharacterController::class, 'liveAction'])
                    ->name('.live-action');

                Route::get('/manga', [CharacterController::class, 'manga'])
                    ->name('.manga');

                Route::get('/people', [CharacterController::class, 'people'])
                    ->name('.people');

                Route::get('/reviews', [ReviewController::class, 'character'])
                    ->name('.reviews');

                Route::get('/songs', [CharacterController::class, 'songs'])
                    ->name('.songs');
            });
    });
