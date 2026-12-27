<?php

use App\Http\Controllers\Web\FeedController;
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

        Route::post('/views', [FeedController::class, 'recordViews'])
            ->middleware('throttle:api.feed')
            ->name('.views');

        Route::get('/bookmarks', [FeedController::class, 'bookmarks'])
            ->middleware('auth')
            ->name('.bookmarks');

        Route::get('/tags/{hashtag}', [FeedController::class, 'tag'])
            ->name('.tags');

        Route::get('/{post}/share', [FeedController::class, 'share'])
            ->can('view', 'post')
            ->name('.share');

        Route::get('/{post}/activity', [FeedController::class, 'activity'])
            ->can('view', 'post')
            ->name('.activity');

        Route::get('/{post}', [FeedController::class, 'show'])
            ->can('view', 'post')
            ->name('.details');
    });
