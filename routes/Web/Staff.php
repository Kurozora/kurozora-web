<?php

use App\Http\Controllers\Web\StaffUserController;
use App\Http\Controllers\Web\SuggestionController;

Route::prefix('/staff')
    ->middleware(['auth'])
    ->name('staff')
    ->group(function () {
        Route::view('/review', 'staff.review')
            ->middleware('can:edit-catalog')
            ->name('.review');

        Route::get('/users/{user}', [StaffUserController::class, 'show'])
            ->name('.users.show');

        Route::get('/suggestions', [SuggestionController::class, 'index'])
            ->middleware('can:edit-catalog')
            ->name('.suggestions.index');

        Route::view('/deleted', 'staff.deleted')
            ->middleware('can:administer')
            ->name('.deleted');

        Route::view('/roles', 'staff.roles')
            ->middleware('can:manage-roles')
            ->name('.roles');
    });
