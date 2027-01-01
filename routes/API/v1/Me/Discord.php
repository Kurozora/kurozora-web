<?php

use App\Http\Controllers\API\v1\MeDiscordController;

Route::prefix('/discord')
    ->middleware('auth.kurozora')
    ->name('.discord')
    ->group(function () {
        Route::post('/', [MeDiscordController::class, 'store'])
            ->name('.store');

        Route::post('/authorization', [MeDiscordController::class, 'authorization'])
            ->name('.authorization');

        Route::post('/delete', [MeDiscordController::class, 'delete'])
            ->name('.delete');
    });
