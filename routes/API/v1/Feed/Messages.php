<?php

use App\Http\Controllers\API\v1\FeedMessageController;

Route::prefix('/messages')
    ->name('.messages')
    ->group(function () {
        Route::post('/views', [FeedMessageController::class, 'recordViews'])
            ->middleware('auth.kurozora:optional')
            ->name('.views');

        Route::get('/{feedMessage}', [FeedMessageController::class, 'details'])
            ->middleware('auth.kurozora:optional')
            ->can('view', 'feedMessage')
            ->name('.details');

        Route::post('/{feedMessage}/update', [FeedMessageController::class, 'update'])
            ->middleware(['auth.kurozora', 'user.not-timed-out'])
            ->can('update', 'feedMessage')
            ->name('.update');

        Route::get('/{feedMessage}/replies', [FeedMessageController::class, 'replies'])
            ->middleware('auth.kurozora:optional')
            ->can('view', 'feedMessage')
            ->name('.replies');

        Route::get('/{feedMessage}/related', [FeedMessageController::class, 'related'])
            ->middleware('auth.kurozora:optional')
            ->can('view', 'feedMessage')
            ->name('.related');

        Route::get('/{feedMessage}/quotes', [FeedMessageController::class, 'quotes'])
            ->middleware('auth.kurozora:optional')
            ->can('view', 'feedMessage')
            ->name('.quotes');

        Route::get('/{feedMessage}/re-shares', [FeedMessageController::class, 'reShares'])
            ->middleware('auth.kurozora:optional')
            ->can('view', 'feedMessage')
            ->name('.reShares');

        Route::post('/{feedMessage}/heart', [FeedMessageController::class, 'heart'])
            ->middleware(['auth.kurozora', 'user.not-timed-out'])
            ->can('view', 'feedMessage')
            ->can('heart', 'feedMessage')
            ->name('.heart');

        Route::post('/{feedMessage}/bookmark', [FeedMessageController::class, 'bookmark'])
            ->middleware('auth.kurozora')
            ->can('view', 'feedMessage')
            ->name('.bookmark');

        Route::post('/{feedMessage}/mute', [FeedMessageController::class, 'mute'])
            ->middleware('auth.kurozora')
            ->can('view', 'feedMessage')
            ->name('.mute');

        Route::post('/{feedMessage}/vote', [FeedMessageController::class, 'vote'])
            ->middleware(['auth.kurozora', 'user.not-timed-out'])
            ->can('view', 'feedMessage')
            ->name('.vote');

        Route::post('/{feedMessage}/report', [FeedMessageController::class, 'report'])
            ->middleware(['auth.kurozora', 'user.not-timed-out'])
            ->can('view', 'feedMessage')
            ->name('.report');

        Route::post('/{feedMessage}/pin', [FeedMessageController::class, 'pin'])
            ->middleware(['auth.kurozora', 'user.not-timed-out'])
            ->can('update', 'feedMessage')
            ->name('.pin');

        Route::post('/{feedMessage}/delete', [FeedMessageController::class, 'delete'])
            ->middleware(['auth.kurozora', 'user.not-timed-out'])
            ->can('delete', 'feedMessage')
            ->name('.delete');
    });
