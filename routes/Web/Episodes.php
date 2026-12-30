<?php

use App\Http\Controllers\API\v1\EpisodeController as EpisodeCommentController;
use App\Http\Controllers\Web\EntryEditController;
use App\Http\Controllers\Web\EpisodeController;
use App\Http\Controllers\Web\ReviewController;
use App\Http\Controllers\Web\SectionController;
use App\Http\Controllers\Web\TitleHistoryController;
use App\Http\Controllers\Web\TitleLockController;

Route::get('/episode/{episode}', function (string $episode) {
    return redirect("/episodes/{$episode}", 301);
})
    ->name('episode.details');

Route::prefix('/episodes')
    ->name('episodes')
    ->group(function () {
        Route::get('/', [EpisodeController::class, 'index'])
            ->name('.index');

        Route::get('/random', [EpisodeController::class, 'random'])
            ->name('.random');

        Route::prefix('{episode}')->group(function () {
            Route::get('/', [EpisodeController::class, 'show'])
                ->name('.details');

            Route::get('/sections/{section}', [SectionController::class, 'episode'])
                ->where('section', 'cast|staff|reviews|suggested-episodes|viewings')
                ->middleware('auth')
                ->name('.section');

            Route::get('/comments', [EpisodeCommentController::class, 'comments'])
                ->name('.comments');

            Route::post('/comments', [EpisodeCommentController::class, 'postComment'])
                ->middleware(['auth', 'user.not-timed-out', 'throttle:api.comments'])
                ->name('.comments.create');

            Route::get('/reviews', [ReviewController::class, 'episode'])
                ->name('.reviews');

            Route::get('/posts', [EpisodeController::class, 'posts'])
                ->name('.posts');

            Route::get('/edit', [EntryEditController::class, 'episode'])
                ->middleware(['auth', 'can:contribute'])
                ->withTrashed()
                ->name('.edit');

            Route::get('/history', [TitleHistoryController::class, 'episode'])
                ->middleware(['auth', 'can:edit-catalog'])
                ->withTrashed()
                ->name('.history');

            Route::get('/locks', [TitleLockController::class, 'episode'])
                ->middleware(['auth', 'can:edit-catalog'])
                ->name('.locks');
        });
    });
