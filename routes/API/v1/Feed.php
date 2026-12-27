<?php

use App\Http\Controllers\API\v1\FeedController;
use App\Http\Controllers\API\v1\FeedMessageDraftController;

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

        Route::get('/drafts', [FeedMessageDraftController::class, 'index'])
            ->middleware('auth.kurozora')
            ->name('.drafts');

        Route::post('/drafts', [FeedMessageDraftController::class, 'create'])
            ->middleware(['auth.kurozora', 'user.not-timed-out'])
            ->name('.drafts.create');

        Route::post('/drafts/{feedMessageDraft}/update', [FeedMessageDraftController::class, 'update'])
            ->middleware(['auth.kurozora', 'user.not-timed-out'])
            ->can('update', 'feedMessageDraft')
            ->name('.drafts.update');

        Route::post('/drafts/{feedMessageDraft}/delete', [FeedMessageDraftController::class, 'delete'])
            ->middleware('auth.kurozora')
            ->can('delete', 'feedMessageDraft')
            ->name('.drafts.delete');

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
