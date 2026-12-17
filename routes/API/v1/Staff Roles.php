<?php

use App\Http\Controllers\API\v1\StaffRoleEditingController;

Route::prefix('/staff-roles/{staffRole}')
    ->name('.staff-roles')
    ->middleware('cache.headers:private;no_cache;etag')
    ->group(function () {
        Route::lookupEditing(StaffRoleEditingController::class);
    });
