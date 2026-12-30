<?php

use App\Http\Controllers\API\v1\EpisodeController;
use App\Http\Controllers\API\v1\EpisodeDeletionController;
use App\Http\Controllers\API\v1\EpisodeEditingController;
use App\Http\Controllers\API\v1\EpisodeMergeController;
use App\Http\Controllers\API\v1\HistoryController;

Route::prefix('/episodes')
    ->name('.episodes')
    ->middleware('cache.headers:private;no_cache;etag')
    ->group(function () {
        Route::get('/', [EpisodeController::class, 'views'])
            ->middleware('auth.kurozora:optional')
            ->name('.index');

        Route::prefix('{episode}')
            ->group(function () {
                Route::get('/', [EpisodeController::class, 'details'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.details');

                Route::get('/cast', [EpisodeController::class, 'cast'])
                    ->name('.cast');

                Route::get('/cast-languages', [EpisodeController::class, 'castLanguages'])
                    ->name('.cast-languages');

                Route::get('/staff', [EpisodeController::class, 'staff'])
                    ->name('.staff');

                Route::get('/suggestions', [EpisodeController::class, 'suggestions'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.suggestions');

                Route::prefix('watched')
                    ->middleware('auth.kurozora')
                    ->group(function () {
                        Route::post('/', [EpisodeController::class, 'watched'])
                            ->name('.watched');

                        Route::delete('/', [EpisodeController::class, 'clearWatched'])
                            ->name('.delete-watched');
                    });

                Route::prefix('rate')
                    ->middleware(['auth.kurozora', 'user.not-timed-out'])
                    ->group(function () {
                        Route::post('/', [EpisodeController::class, 'rate'])
                            ->name('.rate');

                        Route::delete('/', [EpisodeController::class, 'deleteRating'])
                            ->name('.delete-rating');
                    });

                Route::get('/reviews', [EpisodeController::class, 'reviews'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.reviews');

                Route::get('/posts', [EpisodeController::class, 'posts'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.posts');

                Route::get('/comments', [EpisodeController::class, 'comments'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.comments');

                Route::post('/comments', [EpisodeController::class, 'postComment'])
                    ->middleware(['auth.kurozora', 'user.not-timed-out', 'throttle:api.comments'])
                    ->name('.comments.create');

                Route::get('/comment-activity', [EpisodeController::class, 'commentActivity'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.comment-activity');

                Route::get('/history', [HistoryController::class, 'episode'])
                    ->middleware(['auth.kurozora', 'can:edit-catalog'])
                    ->withTrashed()
                    ->name('.history');

                Route::middleware(['auth.kurozora', 'can:contribute'])
                    ->group(function () {
                        Route::get('/edit', [EpisodeEditingController::class, 'edit'])
                            ->name('.edit');

                        Route::get('/edit/search', [EpisodeEditingController::class, 'search'])
                            ->name('.edit.search');

                        Route::get('/edit/row', [EpisodeEditingController::class, 'describeRow'])
                            ->name('.edit.row');

                        Route::middleware('user.not-timed-out')
                            ->group(function () {
                                Route::post('/edit', [EpisodeEditingController::class, 'update'])
                                    ->name('.update');

                                Route::post('/edit/images', [EpisodeEditingController::class, 'stageImage'])
                                    ->name('.edit.images');

                                Route::delete('/edit/images/{upload}', [EpisodeEditingController::class, 'removeStagedImage'])
                                    ->name('.edit.images.destroy');
                            });
                    });

                Route::middleware(['auth.kurozora', 'can:edit-catalog'])
                    ->group(function () {
                        Route::get('/locks', [EpisodeEditingController::class, 'locks'])
                            ->name('.locks');

                        Route::get('/locks/fields', [EpisodeEditingController::class, 'lockableFields'])
                            ->name('.locks.fields');

                        Route::middleware('user.not-timed-out')
                            ->group(function () {
                                Route::post('/history/{contributionChange}/revert', [EpisodeEditingController::class, 'revert'])
                                    ->name('.history.revert');

                                Route::post('/locks', [EpisodeEditingController::class, 'lock'])
                                    ->name('.locks.store');

                                Route::post('/locks/{fieldLock}/release', [EpisodeEditingController::class, 'releaseLock'])
                                    ->name('.locks.release');
                            });
                    });

                Route::middleware(['auth.kurozora', 'can:administer', 'user.not-timed-out'])
                    ->group(function () {
                        Route::get('/delete', [EpisodeDeletionController::class, 'show'])
                            ->name('.delete.show');

                        Route::post('/delete', [EpisodeDeletionController::class, 'delete'])
                            ->name('.delete');

                        Route::post('/delete/cancel', [EpisodeDeletionController::class, 'cancel'])
                            ->name('.delete.cancel');

                        Route::post('/delete/approve', [EpisodeDeletionController::class, 'approve'])
                            ->name('.delete.approve');

                        Route::post('/restore', [EpisodeDeletionController::class, 'restore'])
                            ->withTrashed()
                            ->name('.restore');

                        Route::get('/merge', [EpisodeMergeController::class, 'show'])
                            ->name('.merge.show');

                        Route::get('/merge/plan', [EpisodeMergeController::class, 'plan'])
                            ->name('.merge.plan');

                        Route::post('/merge', [EpisodeMergeController::class, 'merge'])
                            ->name('.merge');

                        Route::post('/merge/cancel', [EpisodeMergeController::class, 'cancel'])
                            ->name('.merge.cancel');

                        Route::post('/merge/approve', [EpisodeMergeController::class, 'approve'])
                            ->name('.merge.approve');

                        Route::post('/merge/undo', [EpisodeMergeController::class, 'undo'])
                            ->withTrashed()
                            ->name('.merge.undo');
                    });
            });
    });
