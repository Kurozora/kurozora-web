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

        Route::get('/for-you', [FeedController::class, 'forYou'])
            ->middleware('auth.kurozora:optional')
            ->name('.for-you');

        Route::get('/bookmarks', [FeedController::class, 'bookmarks'])
            ->middleware('auth.kurozora')
            ->name('.bookmarks');

        Route::get('/glyphs', [FeedController::class, 'glyphs'])
            ->middleware('auth.kurozora')
            ->name('.glyphs');

        Route::get('/hashtags', [FeedController::class, 'trendingHashtags'])
            ->middleware('auth.kurozora:optional')
            ->name('.hashtags.trending');

        Route::get('/hashtags/{hashtag}', [FeedController::class, 'tag'])
            ->middleware('auth.kurozora:optional')
            ->name('.hashtags');

        require 'Feed/Messages.php';
    });
