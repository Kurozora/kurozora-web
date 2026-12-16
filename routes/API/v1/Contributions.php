<?php

use App\Http\Controllers\API\v1\CommunityReviewController;
use App\Http\Controllers\API\v1\NewEntryController;

Route::prefix('/contributions/new')
    ->name('.contributions.create')
    ->middleware(['cache.headers:private;no_cache;etag', 'auth.kurozora', 'can:contribute'])
    ->group(function () {
        Route::get('/{kind}', [NewEntryController::class, 'show'])
            ->whereIn('kind', array_keys(NewEntryController::ENTRIES))
            ->name('.show');

        Route::post('/{kind}', [NewEntryController::class, 'store'])
            ->whereIn('kind', array_keys(NewEntryController::ENTRIES))
            ->middleware('user.not-timed-out')
            ->name('.store');
    });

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
