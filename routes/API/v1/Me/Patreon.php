<?php

use App\Http\Controllers\API\v1\MePatreonController;

Route::prefix('/patreon')
    ->middleware('auth.kurozora')
    ->name('.patreon')
    ->group(function () {
        Route::post('/', [MePatreonController::class, 'store'])
            ->name('.store');

        Route::post('/authorization', [MePatreonController::class, 'authorization'])
            ->name('.authorization');

        Route::post('/delete', [MePatreonController::class, 'delete'])
            ->name('.delete');
    });
