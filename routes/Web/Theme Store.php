<?php

use App\Http\Controllers\Web\ThemeStoreController;

Route::prefix('/theme-store')
    ->name('theme-store')
    ->group(function () {
        Route::get('/', [ThemeStoreController::class, 'index'])
            ->name('.index');

        Route::get('/create', [ThemeStoreController::class, 'create'])
            ->name('.create');
    });
