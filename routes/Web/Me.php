<?php

use App\Http\Controllers\Web\LibrarySyncController;
use App\Http\Controllers\Web\MeController;
use App\Http\Controllers\Web\ShareCardController;
use App\Http\Controllers\Web\SidebarController;

Route::prefix('/me')
    ->middleware(['auth'])
    ->group(function () {
        Route::get('/', [MeController::class, 'index'])
            ->name('me');

        Route::get('/navigation', function () {
            return view('navigation');
        })
            ->name('me.navigation');

        Route::get('/favorites', [MeController::class, 'favorites'])
            ->withoutMiddleware('auth')
            ->name('me.favorites');

        Route::get('/reminders', [MeController::class, 'reminders'])
            ->withoutMiddleware('auth')
            ->name('me.reminders');

        Route::get('/sidebar', [SidebarController::class, 'show'])
            ->name('me.sidebar');

        Route::put('/sidebar/pins', [SidebarController::class, 'updatePins'])
            ->name('me.sidebar.pins');

        Route::get('/library/card/titles', [ShareCardController::class, 'titles'])
            ->name('me.library.card.titles');

        Route::put('/library/card', [ShareCardController::class, 'update'])
            ->name('me.library.card');

        Route::get('/library/sync', [LibrarySyncController::class, 'show'])
            ->middleware('throttle:api.library')
            ->name('me.library.sync');

        Route::post('/library/changes', [LibrarySyncController::class, 'update'])
            ->middleware('throttle:api.library')
            ->name('me.library.changes');
    });
