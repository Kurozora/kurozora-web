<?php

use App\Http\Controllers\API\v1\CharacterController;
use App\Http\Controllers\API\v1\CharacterDeletionController;
use App\Http\Controllers\API\v1\CharacterEditingController;
use App\Http\Controllers\API\v1\CharacterMergeController;
use App\Http\Controllers\API\v1\EntryRandomController;
use App\Http\Controllers\API\v1\HistoryController;

Route::prefix('/characters')
    ->name('.characters')
    ->middleware('cache.headers:private;no_cache;etag')
    ->group(function () {
        Route::get('/', [CharacterController::class, 'index'])
            ->middleware('auth.kurozora:optional')
            ->name('.index');

        Route::get('/random', [EntryRandomController::class, 'character'])
            ->middleware('auth.kurozora:optional')
            ->name('.random');

        Route::prefix('{character}')
            ->group(function () {
                Route::get('/', [CharacterController::class, 'details'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.details');

                Route::get('/gallery', [CharacterController::class, 'gallery'])
                    ->name('.gallery');

                Route::get('/people', [CharacterController::class, 'people'])
                    ->name('.people');

                Route::get('/history', [HistoryController::class, 'character'])
                    ->middleware(['auth.kurozora', 'can:edit-catalog'])
                    ->withTrashed()
                    ->name('.history');

                Route::middleware(['auth.kurozora', 'can:contribute'])
                    ->group(function () {
                        Route::get('/edit', [CharacterEditingController::class, 'edit'])
                            ->name('.edit');

                        Route::get('/edit/search', [CharacterEditingController::class, 'search'])
                            ->name('.edit.search');

                        Route::get('/edit/row', [CharacterEditingController::class, 'describeRow'])
                            ->name('.edit.row');

                        Route::post('/edit', [CharacterEditingController::class, 'update'])
                            ->middleware('user.not-timed-out')
                            ->name('.update');

                        Route::post('/edit/images', [CharacterEditingController::class, 'stageImage'])
                            ->middleware('user.not-timed-out')
                            ->name('.edit.images');

                        Route::delete('/edit/images/{upload}', [CharacterEditingController::class, 'removeStagedImage'])
                            ->name('.edit.images.destroy');
                    });

                Route::middleware(['auth.kurozora', 'can:edit-catalog'])
                    ->group(function () {
                        Route::get('/locks', [CharacterEditingController::class, 'locks'])
                            ->name('.locks');

                        Route::get('/refresh', [CharacterEditingController::class, 'refreshSources'])
                            ->name('.refresh.sources');

                        Route::get('/locks/fields', [CharacterEditingController::class, 'lockableFields'])
                            ->name('.locks.fields');

                        Route::middleware('user.not-timed-out')
                            ->group(function () {
                                Route::post('/history/{contributionChange}/revert', [CharacterEditingController::class, 'revert'])
                                    ->name('.history.revert');

                                Route::post('/refresh', [CharacterEditingController::class, 'refresh'])
                                    ->name('.refresh');

                                Route::post('/locks', [CharacterEditingController::class, 'lock'])
                                    ->name('.locks.store');

                                Route::post('/locks/{fieldLock}/release', [CharacterEditingController::class, 'releaseLock'])
                                    ->name('.locks.release');
                            });
                    });

                Route::middleware(['auth.kurozora', 'can:administer', 'user.not-timed-out'])
                    ->group(function () {
                        Route::get('/delete', [CharacterDeletionController::class, 'show'])
                            ->name('.delete.show');

                        Route::post('/delete', [CharacterDeletionController::class, 'delete'])
                            ->name('.delete');

                        Route::post('/delete/cancel', [CharacterDeletionController::class, 'cancel'])
                            ->name('.delete.cancel');

                        Route::post('/delete/approve', [CharacterDeletionController::class, 'approve'])
                            ->name('.delete.approve');

                        Route::post('/restore', [CharacterDeletionController::class, 'restore'])
                            ->withTrashed()
                            ->name('.restore');

                        Route::get('/merge', [CharacterMergeController::class, 'show'])
                            ->name('.merge.show');

                        Route::get('/merge/plan', [CharacterMergeController::class, 'plan'])
                            ->name('.merge.plan');

                        Route::post('/merge', [CharacterMergeController::class, 'merge'])
                            ->name('.merge');

                        Route::post('/merge/cancel', [CharacterMergeController::class, 'cancel'])
                            ->name('.merge.cancel');

                        Route::post('/merge/approve', [CharacterMergeController::class, 'approve'])
                            ->name('.merge.approve');

                        Route::post('/merge/undo', [CharacterMergeController::class, 'undo'])
                            ->withTrashed()
                            ->name('.merge.undo');
                    });

                Route::get('/anime', [CharacterController::class, 'anime'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.anime');

                Route::get('/episodes', [CharacterController::class, 'episodes'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.episodes');

                Route::get('/literatures', [CharacterController::class, 'literatures'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.literatures');

                Route::get('/games', [CharacterController::class, 'games'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.games');

                Route::get('/live-action', [CharacterController::class, 'liveActions'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.live-action');

                Route::get('/songs', [CharacterController::class, 'songs'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.songs');

                Route::prefix('rate')
                    ->middleware(['auth.kurozora', 'user.not-timed-out'])
                    ->group(function () {
                        Route::post('/', [CharacterController::class, 'rate'])
                            ->name('.rate');

                        Route::delete('/', [CharacterController::class, 'deleteRating'])
                            ->name('.delete-rating');
                    });

                Route::get('/reviews', [CharacterController::class, 'reviews'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.reviews');
            });
    });
