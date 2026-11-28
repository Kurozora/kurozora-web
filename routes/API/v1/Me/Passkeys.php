<?php

use App\Http\Controllers\API\v1\MePasskeyController;

Route::prefix('/passkeys')
    ->middleware('auth.kurozora')
    ->name('.passkeys')
    ->group(function () {
        Route::get('/', [MePasskeyController::class, 'index'])
            ->name('.index');

        Route::post('/', [MePasskeyController::class, 'store'])
            ->middleware('throttle:passkeys')
            ->name('.store');

        Route::post('/options', [MePasskeyController::class, 'registrationOptions'])
            ->middleware('throttle:passkeys')
            ->name('.options');

        Route::get('/confirm/options', [MePasskeyController::class, 'confirmOptions'])
            ->middleware('throttle:passkeys')
            ->name('.confirm.options');

        Route::post('/{credentialID}/delete', [MePasskeyController::class, 'delete'])
            ->middleware('throttle:passkeys')
            ->name('.delete');
    });
