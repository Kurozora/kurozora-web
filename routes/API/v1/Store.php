<?php

use App\Http\Controllers\API\v1\StoreController;
use Illuminate\Support\Facades\Route;

Route::prefix('/store')
    ->name('.store')
    ->group(function () {
        Route::prefix('/subscriptions')
            ->name('.subscriptions')
            ->group(function () {
                Route::post('/apple', [StoreController::class, 'appStoreServerNotification'])
                    ->name('.apple');
            });

        Route::post('/restore-order', [StoreController::class, 'restoreOrder'])
            ->middleware('auth.kurozora')
            ->name('.restore-order');

        Route::post('/verify', [StoreController::class, 'verifyReceipt'])
            ->middleware('auth.kurozora')
            ->name('.verify');

        Route::get('/transactions', [StoreController::class, 'transactions'])
            ->middleware('auth.kurozora')
            ->name('.transactions');
    });
