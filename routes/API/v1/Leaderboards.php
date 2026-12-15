<?php

use App\Http\Controllers\API\v1\LeaderboardController;

Route::prefix('/leaderboards')
    ->name('.leaderboards')
    ->group(function () {
        Route::get('/reputation', [LeaderboardController::class, 'reputation'])
            ->middleware('auth.kurozora:optional')
            ->name('.reputation');
    });
