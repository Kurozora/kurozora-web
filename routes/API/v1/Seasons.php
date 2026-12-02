<?php

use App\Http\Controllers\API\v1\SeasonController;

Route::prefix('/seasons')
    ->name('.seasons')
    ->middleware('cache.headers:private;no_cache;etag')
    ->group(function () {
        Route::get('/', [SeasonController::class, 'views'])
            ->middleware('auth.kurozora:optional')
            ->name('.index');

        Route::prefix('{season}')
            ->group(function () {
                Route::get('/', [SeasonController::class, 'details'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.details');

                Route::get('/characters', [SeasonController::class, 'characters'])
                    ->name('.characters');

                Route::get('/episodes', [SeasonController::class, 'episodes'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.episodes');

                Route::post('/watched', [SeasonController::class, 'watched'])
                    ->middleware('auth.kurozora')
                    ->name('.watched');
            });
    });
