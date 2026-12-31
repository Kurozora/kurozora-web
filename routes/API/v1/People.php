<?php

use App\Http\Controllers\API\v1\EntryRandomController;
use App\Http\Controllers\API\v1\HistoryController;
use App\Http\Controllers\API\v1\PersonController;
use App\Http\Controllers\API\v1\PersonDeletionController;
use App\Http\Controllers\API\v1\PersonEditingController;
use App\Http\Controllers\API\v1\PersonMergeController;

Route::prefix('/people')
    ->name('.people')
    ->middleware('cache.headers:private;no_cache;etag')
    ->group(function () {
        Route::get('/', [PersonController::class, 'index'])
            ->middleware('auth.kurozora:optional')
            ->name('.index');

        Route::get('/random', [EntryRandomController::class, 'person'])
            ->middleware('auth.kurozora:optional')
            ->name('.random');

        Route::prefix('{person}')
            ->group(function () {
                Route::get('/', [PersonController::class, 'details'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.details');

                Route::get('/gallery', [PersonController::class, 'gallery'])
                    ->name('.gallery');

                Route::get('/relationships', [PersonController::class, 'relationships'])
                    ->name('.relationships');

                Route::get('/history', [HistoryController::class, 'person'])
                    ->middleware(['auth.kurozora', 'can:edit-catalog'])
                    ->withTrashed()
                    ->name('.history');

                Route::middleware(['auth.kurozora', 'can:contribute'])
                    ->group(function () {
                        Route::get('/edit', [PersonEditingController::class, 'edit'])
                            ->name('.edit');

                        Route::get('/edit/search', [PersonEditingController::class, 'search'])
                            ->name('.edit.search');

                        Route::get('/edit/row', [PersonEditingController::class, 'describeRow'])
                            ->name('.edit.row');

                        Route::post('/edit', [PersonEditingController::class, 'update'])
                            ->middleware('user.not-timed-out')
                            ->name('.update');

                        Route::post('/edit/images', [PersonEditingController::class, 'stageImage'])
                            ->middleware('user.not-timed-out')
                            ->name('.edit.images');

                        Route::delete('/edit/images/{upload}', [PersonEditingController::class, 'removeStagedImage'])
                            ->name('.edit.images.destroy');
                    });

                Route::middleware(['auth.kurozora', 'can:edit-catalog'])
                    ->group(function () {
                        Route::get('/locks', [PersonEditingController::class, 'locks'])
                            ->name('.locks');

                        Route::get('/refresh', [PersonEditingController::class, 'refreshSources'])
                            ->name('.refresh.sources');

                        Route::get('/locks/fields', [PersonEditingController::class, 'lockableFields'])
                            ->name('.locks.fields');

                        Route::middleware('user.not-timed-out')
                            ->group(function () {
                                Route::post('/history/{contributionChange}/revert', [PersonEditingController::class, 'revert'])
                                    ->name('.history.revert');

                                Route::post('/refresh', [PersonEditingController::class, 'refresh'])
                                    ->name('.refresh');

                                Route::post('/locks', [PersonEditingController::class, 'lock'])
                                    ->name('.locks.store');

                                Route::post('/locks/{fieldLock}/release', [PersonEditingController::class, 'releaseLock'])
                                    ->name('.locks.release');
                            });
                    });

                Route::middleware(['auth.kurozora', 'can:administer', 'user.not-timed-out'])
                    ->group(function () {
                        Route::get('/delete', [PersonDeletionController::class, 'show'])
                            ->name('.delete.show');

                        Route::post('/delete', [PersonDeletionController::class, 'delete'])
                            ->name('.delete');

                        Route::post('/delete/cancel', [PersonDeletionController::class, 'cancel'])
                            ->name('.delete.cancel');

                        Route::post('/delete/approve', [PersonDeletionController::class, 'approve'])
                            ->name('.delete.approve');

                        Route::post('/restore', [PersonDeletionController::class, 'restore'])
                            ->withTrashed()
                            ->name('.restore');

                        Route::get('/merge', [PersonMergeController::class, 'show'])
                            ->name('.merge.show');

                        Route::get('/merge/plan', [PersonMergeController::class, 'plan'])
                            ->name('.merge.plan');

                        Route::post('/merge', [PersonMergeController::class, 'merge'])
                            ->name('.merge');

                        Route::post('/merge/cancel', [PersonMergeController::class, 'cancel'])
                            ->name('.merge.cancel');

                        Route::post('/merge/approve', [PersonMergeController::class, 'approve'])
                            ->name('.merge.approve');

                        Route::post('/merge/undo', [PersonMergeController::class, 'undo'])
                            ->withTrashed()
                            ->name('.merge.undo');
                    });

                Route::get('/anime', [PersonController::class, 'anime'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.anime');

                Route::get('/literatures', [PersonController::class, 'literatures'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.literatures');

                Route::get('/games', [PersonController::class, 'games'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.games');

                Route::get('/live-action', [PersonController::class, 'liveActions'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.live-action');

                Route::get('/songs', [PersonController::class, 'songs'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.songs');

                Route::get('/characters', [PersonController::class, 'characters'])
                    ->name('.characters');

                Route::get('/episodes', [PersonController::class, 'episodes'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.episodes');

                Route::prefix('rate')
                    ->middleware(['auth.kurozora', 'user.not-timed-out'])
                    ->group(function () {
                        Route::post('/', [PersonController::class, 'rate'])
                            ->name('.rate');

                        Route::delete('/', [PersonController::class, 'deleteRating'])
                            ->name('.delete-rating');
                    });

                Route::get('/reviews', [PersonController::class, 'reviews'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.reviews');
            });
    });
