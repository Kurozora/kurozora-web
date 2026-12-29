<?php

use App\Http\Controllers\API\v1\ImageController;

Route::prefix('/images')
    ->name('.images')
    ->group(function () {
        Route::get('/', [ImageController::class, 'index'])
            ->middleware('auth.kurozora:optional')
            ->name('.index');

        Route::get('/random', [ImageController::class, 'random'])
            ->middleware('auth.kurozora:optional')
            ->name('.random');
    });
