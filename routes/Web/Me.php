<?php

use App\Http\Controllers\Web\MeController;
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

        Route::get('/favorites', function () {
            return to_route('profile.anime.favorites', auth()->user());
        })
            ->name('me.favorites');

        Route::get('/reminders', function () {
            return to_route('profile.anime.reminders', auth()->user());
        })
            ->name('me.reminders');

        Route::get('/sidebar', [SidebarController::class, 'show'])
            ->name('me.sidebar');

        Route::put('/sidebar/pins', [SidebarController::class, 'updatePins'])
            ->name('me.sidebar.pins');
    });
