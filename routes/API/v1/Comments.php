<?php

use App\Http\Controllers\API\v1\CommentController;

Route::prefix('/comments/{comment}')
    ->name('.comments')
    ->group(function () {
        Route::get('/replies', [CommentController::class, 'replies'])
            ->middleware('auth.kurozora:optional')
            ->name('.replies');

        Route::post('/heart', [CommentController::class, 'heart'])
            ->middleware(['auth.kurozora', 'user.not-timed-out'])
            ->name('.heart');

        Route::post('/report', [CommentController::class, 'report'])
            ->middleware(['auth.kurozora', 'user.not-timed-out'])
            ->name('.report');

        Route::post('/delete', [CommentController::class, 'delete'])
            ->middleware(['auth.kurozora', 'user.not-timed-out'])
            ->can('delete', 'comment')
            ->name('.delete');
    });
