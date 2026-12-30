<?php

use App\Http\Controllers\API\v1\PostController;
use App\Http\Controllers\API\v1\RecapController;

Route::prefix('/posts')
    ->name('.posts')
    ->group(function () {
        Route::post('/views', [PostController::class, 'recordViews'])
            ->middleware('auth.kurozora:optional')
            ->name('.views');

        Route::get('/{post}', [PostController::class, 'details'])
            ->middleware('auth.kurozora:optional')
            ->can('view', 'post')
            ->name('.details');

        Route::post('/{post}/update', [PostController::class, 'update'])
            ->middleware(['auth.kurozora', 'user.not-timed-out'])
            ->can('update', 'post')
            ->name('.update');

        Route::get('/{post}/replies', [PostController::class, 'replies'])
            ->middleware('auth.kurozora:optional')
            ->can('view', 'post')
            ->name('.replies');

        Route::get('/{post}/related', [PostController::class, 'related'])
            ->middleware('auth.kurozora:optional')
            ->can('view', 'post')
            ->name('.related');

        Route::get('/{post}/quotes', [PostController::class, 'quotes'])
            ->middleware('auth.kurozora:optional')
            ->can('view', 'post')
            ->name('.quotes');

        Route::get('/{post}/reposts', [PostController::class, 'reposts'])
            ->middleware('auth.kurozora:optional')
            ->can('view', 'post')
            ->name('.reposts');

        Route::get('/{post}/recap', [RecapController::class, 'postView'])
            ->middleware('auth.kurozora:optional')
            ->can('view', 'post')
            ->name('.recap');

        Route::get('/{post}/recap/highlights', [RecapController::class, 'postHighlights'])
            ->middleware('auth.kurozora:optional')
            ->can('view', 'post')
            ->name('.recap.highlights');

        Route::get('/{post}/recap/stats', [RecapController::class, 'postStats'])
            ->middleware('auth.kurozora:optional')
            ->can('view', 'post')
            ->name('.recap.stats');

        Route::get('/{post}/recap/cards', [RecapController::class, 'postCards'])
            ->middleware('auth.kurozora:optional')
            ->can('view', 'post')
            ->name('.recap.cards');

        Route::post('/{post}/heart', [PostController::class, 'heart'])
            ->middleware(['auth.kurozora', 'user.not-timed-out'])
            ->can('view', 'post')
            ->can('heart', 'post')
            ->name('.heart');

        Route::post('/{post}/bookmark', [PostController::class, 'bookmark'])
            ->middleware('auth.kurozora')
            ->can('view', 'post')
            ->name('.bookmark');

        Route::post('/{post}/mute', [PostController::class, 'mute'])
            ->middleware('auth.kurozora')
            ->can('view', 'post')
            ->name('.mute');

        Route::post('/{post}/vote', [PostController::class, 'vote'])
            ->middleware(['auth.kurozora', 'user.not-timed-out'])
            ->can('view', 'post')
            ->name('.vote');

        Route::post('/{post}/report', [PostController::class, 'report'])
            ->middleware(['auth.kurozora', 'user.not-timed-out'])
            ->can('view', 'post')
            ->name('.report');

        Route::post('/{post}/pin', [PostController::class, 'pin'])
            ->middleware(['auth.kurozora', 'user.not-timed-out'])
            ->can('update', 'post')
            ->name('.pin');

        Route::post('/{post}/highlight', [PostController::class, 'highlight'])
            ->middleware(['auth.kurozora', 'user.not-timed-out'])
            ->can('update', 'post')
            ->name('.highlight');

        Route::post('/{post}/delete', [PostController::class, 'delete'])
            ->middleware(['auth.kurozora', 'user.not-timed-out'])
            ->can('delete', 'post')
            ->name('.delete');
    });
