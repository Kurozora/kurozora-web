<?php

use App\Http\Controllers\Web\EntryEditController;
use App\Http\Controllers\Web\PlatformController;
use App\Http\Controllers\Web\SectionController;
use App\Http\Controllers\Web\TitleHistoryController;
use App\Http\Controllers\Web\TitleLockController;

Route::prefix('/platforms')
    ->name('platforms')
    ->group(function () {
        Route::get('/', [PlatformController::class, 'index'])
            ->name('.index');

        Route::get('/random', [PlatformController::class, 'random'])
            ->name('.random');

        Route::prefix('{platform}')
            ->group(function () {
                Route::get('/', [PlatformController::class, 'show'])
                    ->name('.details');

                Route::get('/sections/{section}', [SectionController::class, 'platform'])
                    ->where('section', 'games')
                    ->middleware('auth')
                    ->name('.section');

                Route::get('/edit', [EntryEditController::class, 'platform'])
                    ->middleware(['auth', 'can:edit-catalog'])
                    ->withTrashed()
                    ->name('.edit');

                Route::get('/history', [TitleHistoryController::class, 'platform'])
                    ->middleware(['auth', 'can:edit-catalog'])
                    ->withTrashed()
                    ->name('.history');

                Route::get('/locks', [TitleLockController::class, 'platform'])
                    ->middleware(['auth', 'can:edit-catalog'])
                    ->name('.locks');

//                Route::get('/anime', PlatformAnime::class)
//                    ->name('.anime');
//
//                Route::get('/manga', PlatformManga::class)
//                    ->name('.manga');
//
//                Route::get('/games', PlatformGames::class)
//                    ->name('.games');
            });
    });
