<?php

use App\Http\Controllers\Web\SuggestionController;

Route::prefix('/staff')
    ->middleware(['auth', 'can:edit-catalog'])
    ->name('staff')
    ->group(function () {
        Route::get('/suggestions', [SuggestionController::class, 'index'])
            ->name('.suggestions.index');
    });
