<?php

use App\Enums\UserLibraryKind;
use App\Http\Controllers\API\v1\HistoryController;
use App\Http\Controllers\API\v1\LiveActionController;
use App\Http\Controllers\API\v1\LiveActionDeletionController;
use App\Http\Controllers\API\v1\LiveActionEditingController;
use App\Http\Controllers\API\v1\LiveActionMergeController;
use App\Http\Controllers\API\v1\MuseumController;
use App\Http\Controllers\API\v1\ParentalGuideController;
use App\Http\Controllers\API\v1\RelatedLiveActionController;
use App\Http\Controllers\API\v1\TitleBrowseController;
use App\Http\Controllers\API\v1\TitlePollController;
use App\Http\Controllers\API\v1\TrailerController;

Route::prefix('/live-action')
    ->name('.live-action')
    ->middleware('cache.headers:private;no_cache;etag')
    ->group(function () {
        Route::get('/', [LiveActionController::class, 'index'])
            ->middleware('auth.kurozora:optional')
            ->defaults('kind', UserLibraryKind::LiveAction)
            ->name('.index');

        Route::get('/upcoming', [LiveActionController::class, 'upcoming'])
            ->middleware('auth.kurozora:optional')
            ->defaults('kind', UserLibraryKind::LiveAction)
            ->name('.upcoming');

        Route::get('/upcoming/random', [TitleBrowseController::class, 'randomUpcoming'])
            ->middleware('auth.kurozora:optional')
            ->defaults('kind', UserLibraryKind::LiveAction)
            ->name('.upcoming.random');

        Route::get('/trailers', [TrailerController::class, 'index'])
            ->middleware('auth.kurozora:optional')
            ->defaults('kind', UserLibraryKind::LiveAction)
            ->name('.trailers');

        Route::get('/trailers/random', [TitleBrowseController::class, 'randomTrailer'])
            ->middleware('auth.kurozora:optional')
            ->defaults('kind', UserLibraryKind::LiveAction)
            ->name('.trailers.random');

        Route::get('/seasons', [LiveActionController::class, 'browseSeason'])
            ->middleware('auth.kurozora:optional')
            ->defaults('kind', UserLibraryKind::LiveAction)
            ->name('.seasons');

        Route::get('/museum', [MuseumController::class, 'index'])
            ->middleware('auth.kurozora:optional')
            ->defaults('kind', UserLibraryKind::LiveAction)
            ->name('.museum');

        Route::get('/museum/{year}', [MuseumController::class, 'year'])
            ->middleware('auth.kurozora:optional')
            ->defaults('kind', UserLibraryKind::LiveAction)
            ->whereNumber('year')
            ->name('.museum.year');

        Route::prefix('{liveAction}')
            ->group(function () {
                Route::get('/', [LiveActionController::class, 'view'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.view');

                Route::get('/characters', [LiveActionController::class, 'characters'])
                    ->name('.characters');

                Route::get('/history', [HistoryController::class, 'liveAction'])
                    ->middleware(['auth.kurozora', 'can:edit-catalog'])
                    ->withTrashed()
                    ->name('.history');

                Route::middleware(['auth.kurozora', 'can:contribute'])
                    ->group(function () {
                        Route::get('/edit', [LiveActionEditingController::class, 'edit'])
                            ->name('.edit');

                        Route::get('/edit/search', [LiveActionEditingController::class, 'search'])
                            ->name('.edit.search');

                        Route::get('/edit/row', [LiveActionEditingController::class, 'describeRow'])
                            ->name('.edit.row');

                        Route::post('/edit', [LiveActionEditingController::class, 'update'])
                            ->middleware('user.not-timed-out')
                            ->name('.update');

                        Route::post('/edit/images', [LiveActionEditingController::class, 'stageImage'])
                            ->middleware('user.not-timed-out')
                            ->name('.edit.images');

                        Route::delete('/edit/images/{upload}', [LiveActionEditingController::class, 'removeStagedImage'])
                            ->name('.edit.images.destroy');
                    });

                Route::middleware(['auth.kurozora', 'can:edit-catalog'])
                    ->group(function () {
                        Route::get('/locks', [LiveActionEditingController::class, 'locks'])
                            ->name('.locks');

                        Route::get('/locks/fields', [LiveActionEditingController::class, 'lockableFields'])
                            ->name('.locks.fields');

                        Route::middleware('user.not-timed-out')
                            ->group(function () {
                                Route::post('/history/{contributionChange}/revert', [LiveActionEditingController::class, 'revert'])
                                    ->name('.history.revert');

                                Route::post('/locks', [LiveActionEditingController::class, 'lock'])
                                    ->name('.locks.store');

                                Route::post('/locks/{fieldLock}/release', [LiveActionEditingController::class, 'releaseLock'])
                                    ->name('.locks.release');
                            });
                    });

                Route::middleware(['auth.kurozora', 'can:administer', 'user.not-timed-out'])
                    ->group(function () {
                        Route::get('/delete', [LiveActionDeletionController::class, 'show'])
                            ->name('.delete.show');

                        Route::post('/delete', [LiveActionDeletionController::class, 'delete'])
                            ->name('.delete');

                        Route::post('/delete/cancel', [LiveActionDeletionController::class, 'cancel'])
                            ->name('.delete.cancel');

                        Route::post('/delete/approve', [LiveActionDeletionController::class, 'approve'])
                            ->name('.delete.approve');

                        Route::post('/restore', [LiveActionDeletionController::class, 'restore'])
                            ->withTrashed()
                            ->name('.restore');

                        Route::get('/merge', [LiveActionMergeController::class, 'show'])
                            ->name('.merge.show');

                        Route::get('/merge/plan', [LiveActionMergeController::class, 'plan'])
                            ->name('.merge.plan');

                        Route::post('/merge', [LiveActionMergeController::class, 'merge'])
                            ->name('.merge');

                        Route::post('/merge/cancel', [LiveActionMergeController::class, 'cancel'])
                            ->name('.merge.cancel');

                        Route::post('/merge/approve', [LiveActionMergeController::class, 'approve'])
                            ->name('.merge.approve');

                        Route::post('/merge/undo', [LiveActionMergeController::class, 'undo'])
                            ->withTrashed()
                            ->name('.merge.undo');
                    });

                Route::get('/cast', [LiveActionController::class, 'cast'])
                    ->name('.cast');

                Route::get('/cast-languages', [LiveActionController::class, 'castLanguages'])
                    ->name('.cast-languages');

                Route::get('/languages', [LiveActionController::class, 'languages'])
                    ->name('.languages');

                Route::get('/polls', [TitlePollController::class, 'indexForLiveAction'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.polls');

                Route::get('/related-shows', [LiveActionController::class, 'relatedShows'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.related-shows');

                Route::get('/related-literatures', [LiveActionController::class, 'relatedLiteratures'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.related-literatures');

                Route::get('/related-games', [LiveActionController::class, 'relatedGames'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.related-games');

                Route::get('/related-live-action', [RelatedLiveActionController::class, 'indexForLiveAction'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.related-live-action');

                Route::get('/songs', [LiveActionController::class, 'songs'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.songs');

                Route::get('/staff', [LiveActionController::class, 'staff'])
                    ->name('.staff');

                Route::get('/studios', [LiveActionController::class, 'studios'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.studios');

                Route::get('/more-by-studio', [LiveActionController::class, 'moreByStudio'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.more-by-studio');

                Route::prefix('rate')
                    ->middleware(['auth.kurozora', 'user.not-timed-out'])
                    ->group(function () {
                        Route::post('/', [LiveActionController::class, 'rate'])
                            ->name('.rate');

                        Route::delete('/', [LiveActionController::class, 'deleteRating'])
                            ->name('.delete-rating');
                    });

                Route::get('/reviews', [LiveActionController::class, 'reviews'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.reviews');

                Route::prefix('parentalguide')
                    ->name('.parentalguide')
                    ->group(function () {
                        Route::get('/', [ParentalGuideController::class, 'indexForLiveAction'])
                            ->middleware('auth.kurozora:optional')
                            ->name('.index');

                        Route::post('/', [ParentalGuideController::class, 'storeForLiveAction'])
                            ->middleware(['auth.kurozora', 'user.not-timed-out'])
                            ->name('.store');
                    });
            });
    });
