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

        Route::get('/{feedMessage}/share', [FeedController::class, 'share'])
            ->can('view', 'feedMessage')
            ->name('.share');

        Route::get('/{feedMessage}/activity', [FeedController::class, 'activity'])
            ->can('view', 'feedMessage')
            ->name('.activity');

        Route::get('/{feedMessage}', [FeedController::class, 'show'])
            ->can('view', 'feedMessage')
            ->name('.details');
    });
