<?php

use App\Http\Controllers\Web\JournalController;

Route::prefix('/journal')
    ->middleware(['auth'])
    ->name('journal')
    ->group(function () {
        Route::get('/', [JournalController::class, 'index'])
            ->name('.index');

        Route::get('/undated', [JournalController::class, 'undated'])
            ->name('.undated');

        Route::get('/episodes', [JournalController::class, 'episodes'])
            ->name('.episodes');

        Route::get('/day', [JournalController::class, 'day'])
            ->name('.day');
    });
