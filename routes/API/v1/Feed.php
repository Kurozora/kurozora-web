<?php

use App\Http\Controllers\API\v1\FeedController;

Route::prefix('/feed')
    ->name('.feed')
    ->middleware('throttle:api.feed')
    ->group(function () {
        Route::post('/', [FeedController::class, 'post'])
            ->middleware(['auth.kurozora', 'user.not-timed-out']);

        Route::get('/home', [FeedController::class, 'home'])
            ->middleware('auth.kurozora')
            ->name('.home');

        Route::get('/explore', [FeedController::class, 'explore'])
            ->middleware('auth.kurozora:optional')
            ->name('.global');

        Route::get('/hashtags/{hashtag}', [FeedController::class, 'tag'])
            ->middleware('auth.kurozora:optional')
            ->name('.hashtags');

        require 'Feed/Messages.php';
    });
