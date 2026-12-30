<?php

use App\Http\Controllers\API\v1\AuthorizationController;

Route::prefix('/oauth')
    ->name('.oauth')
    ->group(function () {
        Route::post('/token', [AuthorizationController::class, 'token'])
            ->middleware('throttle:passkeys')
            ->name('.token');
    });
