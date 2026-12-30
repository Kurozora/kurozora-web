<?php

use App\Http\Controllers\API\v1\RoomController;

Route::prefix('/rooms')
    ->name('.rooms')
    ->middleware('throttle:api.rooms')
    ->group(function () {
        Route::get('/', [RoomController::class, 'index'])
            ->middleware('auth.kurozora:optional')
            ->name('.index');

        Route::post('/', [RoomController::class, 'create'])
            ->middleware(['auth.kurozora', 'user.not-timed-out'])
            ->name('.create');

        Route::get('/episodes', [RoomController::class, 'episodes'])
            ->middleware('auth.kurozora')
            ->name('.episodes');

        Route::prefix('{room}')
            ->group(function () {
                Route::get('/', [RoomController::class, 'details'])
                    ->name('.details');

                Route::post('/join', [RoomController::class, 'join'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.join');

                Route::post('/connect', [RoomController::class, 'connect'])
                    ->name('.connect');

                Route::post('/update', [RoomController::class, 'update'])
                    ->name('.update');

                Route::post('/end', [RoomController::class, 'end'])
                    ->name('.end');

                Route::post('/users/{user}/remove', [RoomController::class, 'removeUser'])
                    ->name('.users.remove');
            });
    });
