<?php

use App\Http\Controllers\Web\FeedController;
use App\Http\Controllers\Web\GlyphController;
use App\Http\Controllers\Web\RecapController;
use App\Http\Controllers\Web\SectionController;

Route::prefix('feed')
    ->name('feed')
    ->group(function () {
        Route::get('/', [FeedController::class, 'index'])
            ->name('.index');

        Route::get('/section', [SectionController::class, 'feed'])
            ->name('.section');

        Route::get('/mentions/search', [FeedController::class, 'searchMentions'])
            ->name('.mentions.search');

        Route::get('/glyphs', [GlyphController::class, 'index'])
            ->name('.glyphs');

        Route::get('/glyphs/preferences', [GlyphController::class, 'preferences'])
            ->middleware('auth')
            ->name('.glyphs.preferences');

        Route::post('/glyphs/preferences', [GlyphController::class, 'updatePreferences'])
            ->middleware(['auth', 'throttle:api.feed'])
            ->name('.glyphs.preferences.update');

        Route::post('/views', [FeedController::class, 'recordViews'])
            ->middleware('throttle:api.feed')
            ->name('.views');

        Route::get('/bookmarks', [FeedController::class, 'bookmarks'])
            ->middleware('auth')
            ->name('.bookmarks');

        Route::get('/tags/{hashtag}', [FeedController::class, 'tag'])
            ->name('.tags');

        Route::get('/{post}/activity', [FeedController::class, 'activity'])
            ->can('view', 'post')
            ->name('.activity');

        Route::get('/{post}/recap', [RecapController::class, 'post'])
            ->can('view', 'post')
            ->name('.recap');

        Route::get('/{post}/recap/cards', [RecapController::class, 'postCards'])
            ->can('view', 'post')
            ->name('.recap.cards');

        Route::get('/{post}', [FeedController::class, 'show'])
            ->can('view', 'post')
            ->name('.details');
    });
