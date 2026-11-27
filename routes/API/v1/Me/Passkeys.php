<?php

use App\Http\Controllers\API\v1\MePasskeyController;

Route::prefix('/passkeys')
    ->middleware('auth.kurozora')
    ->name('.passkeys')
    ->group(function () {
        Route::get('/confirm/options', [MePasskeyController::class, 'confirmOptions'])
            ->middleware('throttle:passkeys')
            ->name('.confirm.options');
    });
