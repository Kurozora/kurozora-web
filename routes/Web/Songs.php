<?php

use App\Http\Controllers\Web\EntryEditController;
use App\Http\Controllers\Web\ReviewController;
use App\Http\Controllers\Web\SectionController;
use App\Http\Controllers\Web\SongController;
use App\Http\Controllers\Web\SongLyricsController;
use App\Http\Controllers\Web\TitleHistoryController;
use App\Http\Controllers\Web\TitleLockController;

Route::prefix('/songs')
    ->name('songs')
    ->group(function () {
        Route::get('/', [SongController::class, 'index'])
            ->name('.index');

        Route::get('/random', [SongController::class, 'random'])
            ->name('.random');

        Route::prefix('{song}')
            ->group(function () {
                Route::get('/', [SongController::class, 'show'])
                    ->name('.details');

                Route::get('/sections/{section}', [SectionController::class, 'song'])
                    ->where('section', 'anime|games|live-action|reviews')
                    ->middleware('auth')
                    ->name('.section');

                Route::get('/lyrics', [SongLyricsController::class, 'show'])
                    ->name('.lyrics');

                Route::get('/edit', [EntryEditController::class, 'song'])
                    ->middleware(['auth', 'can:contribute'])
                    ->withTrashed()
                    ->name('.edit');

                Route::get('/edit/lyrics', [EntryEditController::class, 'songLyrics'])
                    ->middleware(['auth', 'can:contribute'])
                    ->name('.edit.lyrics');

                Route::get('/history', [TitleHistoryController::class, 'song'])
                    ->middleware(['auth', 'can:edit-catalog'])
                    ->withTrashed()
                    ->name('.history');

                Route::get('/locks', [TitleLockController::class, 'song'])
                    ->middleware(['auth', 'can:edit-catalog'])
                    ->name('.locks');

                Route::get('/reviews', [ReviewController::class, 'song'])
                    ->name('.reviews');
            });
    });
