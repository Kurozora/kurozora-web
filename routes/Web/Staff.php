<?php

use App\Http\Controllers\Web\SuggestionController;

Route::prefix('/staff')
    ->middleware(['auth'])
    ->name('staff')
    ->group(function () {
        Route::get('/suggestions', [SuggestionController::class, 'index'])
            ->middleware('can:edit-catalog')
            ->name('.suggestions.index');

        Route::view('/roles', 'staff.roles')
            ->middleware('can:manage-roles')
            ->name('.roles');
    });
