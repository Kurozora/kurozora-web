<?php

use App\Http\Controllers\Web\StatsController;

Route::prefix('/stats')
    ->name('stats')
    ->group(function () {
        Route::get('/', [StatsController::class, 'index'])
            ->name('.index');

        Route::get('/online', [StatsController::class, 'online'])
            ->middleware('auth')
            ->name('.online');
    });
