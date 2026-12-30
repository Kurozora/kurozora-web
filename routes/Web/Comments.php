<?php

use App\Http\Controllers\API\v1\CommentController;

Route::prefix('/comments/{comment}')
    ->name('comments')
    ->group(function () {
        Route::get('/replies', [CommentController::class, 'replies'])
            ->name('.replies');

        Route::middleware(['auth', 'user.not-timed-out'])
            ->group(function () {
                Route::post('/heart', [CommentController::class, 'heart'])
                    ->name('.heart');

                Route::post('/report', [CommentController::class, 'report'])
                    ->name('.report');

                Route::post('/delete', [CommentController::class, 'delete'])
                    ->can('delete', 'comment')
                    ->name('.delete');
            });
    });
