<?php

use App\Http\Controllers\API\v1\FeedController;
use App\Http\Controllers\API\v1\GlyphController;
use App\Http\Controllers\API\v1\PostDraftController;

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

        Route::get('/likes', [FeedController::class, 'likes'])
            ->middleware('auth.kurozora')
            ->name('.likes');

        Route::get('/drafts', [PostDraftController::class, 'index'])
            ->middleware('auth.kurozora')
            ->name('.drafts');

        Route::post('/drafts', [PostDraftController::class, 'create'])
            ->middleware(['auth.kurozora', 'user.not-timed-out'])
            ->name('.drafts.create');

        Route::post('/drafts/{postDraft}/update', [PostDraftController::class, 'update'])
            ->middleware(['auth.kurozora', 'user.not-timed-out'])
            ->can('update', 'postDraft')
            ->name('.drafts.update');

        Route::post('/drafts/{postDraft}/delete', [PostDraftController::class, 'delete'])
            ->middleware('auth.kurozora')
            ->can('delete', 'postDraft')
            ->name('.drafts.delete');

        Route::get('/glyphs', [FeedController::class, 'glyphs'])
            ->middleware('auth.kurozora')
            ->name('.glyphs');

        Route::get('/glyphs/preferences', [GlyphController::class, 'preferences'])
            ->middleware('auth.kurozora')
            ->name('.glyphs.preferences');

        Route::post('/glyphs/preferences', [GlyphController::class, 'updatePreferences'])
            ->middleware('auth.kurozora')
            ->name('.glyphs.preferences.update');

        Route::get('/spoilers', [FeedController::class, 'spoilers'])
            ->middleware('auth.kurozora')
            ->name('.spoilers');

        Route::get('/poll-releases', [FeedController::class, 'pollReleases'])
            ->middleware('auth.kurozora')
            ->name('.poll-releases');

        Route::get('/board-titles', [FeedController::class, 'boardTitles'])
            ->middleware('auth.kurozora')
            ->name('.board-titles');

        Route::get('/hashtags', [FeedController::class, 'trendingHashtags'])
            ->middleware('auth.kurozora:optional')
            ->name('.hashtags.trending');

        Route::get('/hashtags/{hashtag}', [FeedController::class, 'tag'])
            ->middleware('auth.kurozora:optional')
            ->name('.hashtags');

        require 'Feed/Posts.php';

        // Used by app versions up to 1.16.0.
        require 'Feed/Messages.php';
    });
