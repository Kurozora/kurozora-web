<?php

use App\Http\Controllers\Web\ThemeStoreController;

Route::prefix('/theme-store')
    ->name('theme-store')
    ->group(function () {
        Route::get('/', [ThemeStoreController::class, 'index'])
            ->name('.index');

        Route::post('/mine', [ThemeStoreController::class, 'storeMine'])
            ->middleware(['auth', 'user.is-pro-or-subscribed'])
            ->name('.store-mine');

        Route::put('/mine/{userAppTheme}', [ThemeStoreController::class, 'updateMine'])
            ->middleware(['auth', 'user.is-pro-or-subscribed'])
            ->name('.update-mine');

        Route::delete('/mine/{userAppTheme}', [ThemeStoreController::class, 'destroyMine'])
            ->middleware(['auth', 'user.is-pro-or-subscribed'])
            ->name('.destroy-mine');
    });
