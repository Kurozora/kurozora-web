<?php

use App\Http\Controllers\API\v1\MeTwoFactorAuthenticationController;

Route::prefix('/two-factor')
    ->middleware('auth.kurozora')
    ->name('.two-factor')
    ->group(function () {
        Route::post('/', [MeTwoFactorAuthenticationController::class, 'enable'])
            ->name('.enable');

        Route::post('/confirm', [MeTwoFactorAuthenticationController::class, 'confirm'])
            ->name('.confirm');

        Route::post('/recovery-codes', [MeTwoFactorAuthenticationController::class, 'recoveryCodes'])
            ->name('.recovery-codes');

        Route::post('/recovery-codes/update', [MeTwoFactorAuthenticationController::class, 'regenerateRecoveryCodes'])
            ->name('.recovery-codes.update');

        Route::post('/delete', [MeTwoFactorAuthenticationController::class, 'disable'])
            ->name('.delete');
    });
