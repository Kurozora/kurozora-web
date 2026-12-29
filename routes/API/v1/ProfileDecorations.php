<?php

use App\Http\Controllers\API\v1\ProfileDecorationController;

Route::prefix('/profile-decorations')
    ->name('.profile-decorations')
    ->middleware('cache.headers:private;no_cache;etag')
    ->group(function () {
        Route::get('/', [ProfileDecorationController::class, 'index'])
            ->middleware('auth.kurozora')
            ->name('.index');
    });
