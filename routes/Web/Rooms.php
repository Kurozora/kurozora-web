<?php

use App\Http\Controllers\API\v1\RoomController as APIRoomController;
use App\Http\Controllers\Web\RoomController;

Route::prefix('rooms')
    ->name('rooms')
    ->group(function () {
        Route::get('/', [RoomController::class, 'index'])
            ->name('.index');

        Route::get('/{room}', [RoomController::class, 'show'])
            ->name('.details');

        Route::post('/{room}/join', [APIRoomController::class, 'join'])
            ->middleware('throttle:api.rooms')
            ->name('.join');
    });
