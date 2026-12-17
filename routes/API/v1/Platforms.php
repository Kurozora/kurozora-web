<?php

use App\Http\Controllers\API\v1\PlatformEditingController;

Route::prefix('/platforms/{platform}')
    ->name('.platforms')
    ->middleware('cache.headers:private;no_cache;etag')
    ->group(function () {
        Route::lookupEditing(PlatformEditingController::class);
    });
