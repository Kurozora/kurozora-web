<?php

use App\Http\Controllers\API\v1\HistoryController;
use App\Http\Controllers\API\v1\SeasonController;
use App\Http\Controllers\API\v1\SeasonDeletionController;
use App\Http\Controllers\API\v1\SeasonEditingController;
use App\Http\Controllers\API\v1\SeasonMergeController;
use App\Http\Controllers\API\v1\TitleBrowseController;
use App\Services\EpisodeToolsService;

Route::prefix('/seasons')
    ->name('.seasons')
    ->middleware('cache.headers:private;no_cache;etag')
    ->group(function () {
        Route::get('/', [SeasonController::class, 'views'])
            ->middleware('auth.kurozora:optional')
            ->name('.index');

        Route::prefix('{season}')
            ->group(function () {
                Route::get('/', [SeasonController::class, 'details'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.details');

                Route::get('/characters', [SeasonController::class, 'characters'])
                    ->name('.characters');

                Route::get('/episodes', [SeasonController::class, 'episodes'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.episodes');

                Route::get('/episodes/random', [TitleBrowseController::class, 'randomSeasonEpisode'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.episodes.random');

                Route::post('/watched', [SeasonController::class, 'watched'])
                    ->middleware('auth.kurozora')
                    ->name('.watched');

                Route::get('/history', [HistoryController::class, 'season'])
                    ->middleware(['auth.kurozora', 'can:edit-catalog'])
                    ->withTrashed()
                    ->name('.history');

                Route::middleware(['auth.kurozora', 'can:contribute'])
                    ->group(function () {
                        Route::get('/edit', [SeasonEditingController::class, 'edit'])
                            ->name('.edit');

                        Route::get('/edit/search', [SeasonEditingController::class, 'search'])
                            ->name('.edit.search');

                        Route::get('/edit/row', [SeasonEditingController::class, 'describeRow'])
                            ->name('.edit.row');

                        Route::get('/episodes/new', [SeasonEditingController::class, 'newEpisode'])
                            ->name('.episodes.new');

                        Route::middleware('user.not-timed-out')
                            ->group(function () {
                                Route::post('/edit', [SeasonEditingController::class, 'update'])
                                    ->name('.update');

                                Route::post('/edit/images', [SeasonEditingController::class, 'stageImage'])
                                    ->name('.edit.images');

                                Route::delete('/edit/images/{upload}', [SeasonEditingController::class, 'removeStagedImage'])
                                    ->name('.edit.images.destroy');

                                Route::post('/episodes', [SeasonEditingController::class, 'createEpisode'])
                                    ->name('.episodes.create');
                            });
                    });

                Route::middleware(['auth.kurozora', 'can:edit-catalog'])
                    ->group(function () {
                        Route::get('/locks', [SeasonEditingController::class, 'locks'])
                            ->name('.locks');

                        Route::get('/locks/fields', [SeasonEditingController::class, 'lockableFields'])
                            ->name('.locks.fields');

                        Route::get('/episodes/renumber', [SeasonEditingController::class, 'renumberPlan'])
                            ->name('.episodes.renumber.plan');

                        Route::post('/episodes/renumber', [SeasonEditingController::class, 'renumber'])
                            ->middleware('user.not-timed-out')
                            ->name('.episodes.renumber');

                        Route::get('/episodes/tools', [SeasonEditingController::class, 'episodeTools'])
                            ->name('.episodes.tools.index');

                        Route::get('/episodes/tools/{tool}', [SeasonEditingController::class, 'episodeToolPlan'])
                            ->whereIn('tool', EpisodeToolsService::TOOLS)
                            ->name('.episodes.tools.plan');

                        Route::post('/episodes/tools/{tool}', [SeasonEditingController::class, 'useEpisodeTool'])
                            ->whereIn('tool', EpisodeToolsService::TOOLS)
                            ->middleware('user.not-timed-out')
                            ->name('.episodes.tools');

                        Route::middleware('user.not-timed-out')
                            ->group(function () {
                                Route::post('/history/{contributionChange}/revert', [SeasonEditingController::class, 'revert'])
                                    ->name('.history.revert');

                                Route::post('/locks', [SeasonEditingController::class, 'lock'])
                                    ->name('.locks.store');

                                Route::post('/locks/{fieldLock}/release', [SeasonEditingController::class, 'releaseLock'])
                                    ->name('.locks.release');
                            });
                    });

                Route::middleware(['auth.kurozora', 'can:administer', 'user.not-timed-out'])
                    ->group(function () {
                        Route::get('/delete', [SeasonDeletionController::class, 'show'])
                            ->name('.delete.show');

                        Route::post('/delete', [SeasonDeletionController::class, 'delete'])
                            ->name('.delete');

                        Route::post('/delete/cancel', [SeasonDeletionController::class, 'cancel'])
                            ->name('.delete.cancel');

                        Route::post('/delete/approve', [SeasonDeletionController::class, 'approve'])
                            ->name('.delete.approve');

                        Route::post('/restore', [SeasonDeletionController::class, 'restore'])
                            ->withTrashed()
                            ->name('.restore');

                        Route::get('/merge', [SeasonMergeController::class, 'show'])
                            ->name('.merge.show');

                        Route::get('/merge/plan', [SeasonMergeController::class, 'plan'])
                            ->name('.merge.plan');

                        Route::post('/merge', [SeasonMergeController::class, 'merge'])
                            ->name('.merge');

                        Route::post('/merge/cancel', [SeasonMergeController::class, 'cancel'])
                            ->name('.merge.cancel');

                        Route::post('/merge/approve', [SeasonMergeController::class, 'approve'])
                            ->name('.merge.approve');

                        Route::post('/merge/undo', [SeasonMergeController::class, 'undo'])
                            ->withTrashed()
                            ->name('.merge.undo');
                    });
            });
    });
