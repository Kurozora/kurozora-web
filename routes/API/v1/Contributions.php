<?php

use App\Http\Controllers\API\v1\CommunityReviewController;

Route::prefix('/contributions/review')
    ->name('.contributions.review')
    ->middleware(['cache.headers:private;no_cache;etag', 'auth.kurozora', 'can:review-contributions'])
    ->group(function () {
        Route::get('/', [CommunityReviewController::class, 'index'])
            ->name('.index');

        Route::post('/{contributionChange}/vote', [CommunityReviewController::class, 'vote'])
            ->middleware('user.not-timed-out')
            ->name('.vote');
    });
