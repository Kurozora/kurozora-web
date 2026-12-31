<?php

use App\Http\Controllers\Web\Profile\LibraryController;

Route::prefix('/library')
    ->name('library')
    ->group(function () {
        Route::get('/', [LibraryController::class, 'latest'])
            ->name('.index');
    });
