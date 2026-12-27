<?php

use App\Http\Controllers\Web\SectionController;
use App\Http\Controllers\Web\UpNextController;

Route::prefix('/up-next')
    ->middleware(['auth'])
    ->name('up-next')
    ->group(function () {
        Route::get('/', function() {
            return to_route('up-next.episodes');
        })
            ->withoutMiddleware('auth')
            ->name('.index');

        Route::get('/episodes', [UpNextController::class, 'episodes'])
            ->withoutMiddleware('auth')
            ->name('.episodes');

        Route::get('/section/{section}', [SectionController::class, 'upNext'])
            ->where('section', 'recently-watched')
            ->name('.section');
    });
