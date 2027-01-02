<?php

use App\Http\Controllers\API\v1\UserReadingController;

Route::prefix('/chapters')
    ->middleware('auth.kurozora')
    ->name('.chapters')
    ->group(function () {
        Route::post('/read', [UserReadingController::class, 'chaptersRead'])
            ->name('.read');
    });

Route::prefix('/volumes')
    ->middleware('auth.kurozora')
    ->name('.volumes')
    ->group(function () {
        Route::post('/read', [UserReadingController::class, 'volumesRead'])
            ->name('.read');
    });
