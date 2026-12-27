<?php

use App\Http\Controllers\API\v1\MeController;

Route::prefix('/posts')
    ->middleware('auth.kurozora')
    ->name('.posts')
    ->group(function () {
        Route::get('/', [MeController::class, 'getPosts'])
            ->name('.details');
    });
