<?php

use App\Http\Controllers\Web\RecapController;

Route::prefix('/recap')
    ->name('recap')
    ->middleware(['auth'])
    ->group(function () {
        Route::get('/', [RecapController::class, 'index'])
            ->name('.index');

        Route::get('/{year}/{month}/cards', [RecapController::class, 'cards'])
            ->where(['year' => '\d{4}', 'month' => '\d|1[0-2]'])
            ->middleware('throttle:60,1')
            ->name('.cards');
    });
