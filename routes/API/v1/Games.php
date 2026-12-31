<?php

use App\Enums\UserLibraryKind;
use App\Http\Controllers\API\v1\GameController;
use App\Http\Controllers\API\v1\GameDeletionController;
use App\Http\Controllers\API\v1\GameEditingController;
use App\Http\Controllers\API\v1\GameMergeController;
use App\Http\Controllers\API\v1\HistoryController;
use App\Http\Controllers\API\v1\MuseumController;
use App\Http\Controllers\API\v1\ParentalGuideController;
use App\Http\Controllers\API\v1\RelatedLiveActionController;
use App\Http\Controllers\API\v1\TitleBrowseController;
use App\Http\Controllers\API\v1\TitlePollController;
use App\Http\Controllers\API\v1\TrailerController;

Route::prefix('/games')
    ->name('.games')
    ->middleware('cache.headers:private;no_cache;etag')
    ->group(function () {
        Route::get('/', [GameController::class, 'index'])
            ->middleware('auth.kurozora:optional')
            ->name('.index');

        Route::get('/upcoming', [GameController::class, 'upcoming'])
            ->middleware('auth.kurozora:optional')
            ->name('.upcoming');

        Route::get('/upcoming/random', [TitleBrowseController::class, 'randomUpcoming'])
            ->middleware('auth.kurozora:optional')
            ->defaults('kind', UserLibraryKind::Game)
            ->name('.upcoming.random');

        Route::get('/adapted', [GameController::class, 'adapted'])
            ->middleware('auth.kurozora:optional')
            ->name('.adapted');

        Route::get('/adapted/random', [TitleBrowseController::class, 'randomAdapted'])
            ->middleware('auth.kurozora:optional')
            ->defaults('kind', UserLibraryKind::Game)
            ->name('.adapted.random');

        Route::get('/trailers/random', [TitleBrowseController::class, 'randomTrailer'])
            ->middleware('auth.kurozora:optional')
            ->defaults('kind', UserLibraryKind::Game)
            ->name('.trailers.random');

        Route::get('/trailers', [TrailerController::class, 'index'])
            ->middleware('auth.kurozora:optional')
            ->defaults('kind', UserLibraryKind::Game)
            ->name('.trailers');

        Route::get('/seasons', [GameController::class, 'browseSeason'])
            ->middleware('auth.kurozora:optional')
            ->name('.seasons');

        Route::get('/museum', [MuseumController::class, 'index'])
            ->middleware('auth.kurozora:optional')
            ->defaults('kind', UserLibraryKind::Game)
            ->name('.museum');

        Route::get('/museum/{year}', [MuseumController::class, 'year'])
            ->middleware('auth.kurozora:optional')
            ->defaults('kind', UserLibraryKind::Game)
            ->whereNumber('year')
            ->name('.museum.year');

        Route::prefix('{game}')
            ->group(function () {
                Route::get('/', [GameController::class, 'view'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.view');

                Route::get('/characters', [GameController::class, 'characters'])
                    ->name('.characters');

                Route::get('/editorial', [GameController::class, 'editorial'])
                    ->name('.editorial');

                Route::get('/history', [HistoryController::class, 'game'])
                    ->middleware(['auth.kurozora', 'can:edit-catalog'])
                    ->withTrashed()
                    ->name('.history');

                Route::middleware(['auth.kurozora', 'can:contribute'])
                    ->group(function () {
                        Route::get('/edit', [GameEditingController::class, 'edit'])
                            ->name('.edit');

                        Route::get('/edit/search', [GameEditingController::class, 'search'])
                            ->name('.edit.search');

                        Route::get('/edit/row', [GameEditingController::class, 'describeRow'])
                            ->name('.edit.row');

                        Route::post('/edit', [GameEditingController::class, 'update'])
                            ->middleware('user.not-timed-out')
                            ->name('.update');

                        Route::post('/edit/images', [GameEditingController::class, 'stageImage'])
                            ->middleware('user.not-timed-out')
                            ->name('.edit.images');

                        Route::delete('/edit/images/{upload}', [GameEditingController::class, 'removeStagedImage'])
                            ->name('.edit.images.destroy');
                    });

                Route::middleware(['auth.kurozora', 'can:edit-catalog'])
                    ->group(function () {
                        Route::get('/locks', [GameEditingController::class, 'locks'])
                            ->name('.locks');

                        Route::get('/refresh', [GameEditingController::class, 'refreshSources'])
                            ->name('.refresh.sources');

                        Route::get('/locks/fields', [GameEditingController::class, 'lockableFields'])
                            ->name('.locks.fields');

                        Route::middleware('user.not-timed-out')
                            ->group(function () {
                                Route::post('/history/{contributionChange}/revert', [GameEditingController::class, 'revert'])
                                    ->name('.history.revert');

                                Route::post('/refresh', [GameEditingController::class, 'refresh'])
                                    ->name('.refresh');

                                Route::post('/locks', [GameEditingController::class, 'lock'])
                                    ->name('.locks.store');

                                Route::post('/locks/{fieldLock}/release', [GameEditingController::class, 'releaseLock'])
                                    ->name('.locks.release');
                            });
                    });

                Route::middleware(['auth.kurozora', 'can:administer', 'user.not-timed-out'])
                    ->group(function () {
                        Route::get('/delete', [GameDeletionController::class, 'show'])
                            ->name('.delete.show');

                        Route::post('/delete', [GameDeletionController::class, 'delete'])
                            ->name('.delete');

                        Route::post('/delete/cancel', [GameDeletionController::class, 'cancel'])
                            ->name('.delete.cancel');

                        Route::post('/delete/approve', [GameDeletionController::class, 'approve'])
                            ->name('.delete.approve');

                        Route::post('/restore', [GameDeletionController::class, 'restore'])
                            ->withTrashed()
                            ->name('.restore');

                        Route::get('/merge', [GameMergeController::class, 'show'])
                            ->name('.merge.show');

                        Route::get('/merge/plan', [GameMergeController::class, 'plan'])
                            ->name('.merge.plan');

                        Route::post('/merge', [GameMergeController::class, 'merge'])
                            ->name('.merge');

                        Route::post('/merge/cancel', [GameMergeController::class, 'cancel'])
                            ->name('.merge.cancel');

                        Route::post('/merge/approve', [GameMergeController::class, 'approve'])
                            ->name('.merge.approve');

                        Route::post('/merge/undo', [GameMergeController::class, 'undo'])
                            ->withTrashed()
                            ->name('.merge.undo');
                    });

                Route::get('/cast', [GameController::class, 'cast'])
                    ->name('.cast');

                Route::get('/cast-languages', [GameController::class, 'castLanguages'])
                    ->name('.cast-languages');

                Route::get('/languages', [GameController::class, 'languages'])
                    ->name('.languages');

                Route::get('/polls', [TitlePollController::class, 'indexForGame'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.polls');

                Route::get('/related-shows', [GameController::class, 'relatedShows'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.related-shows');

                Route::get('/related-literatures', [GameController::class, 'relatedLiteratures'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.related-literatures');

                Route::get('/related-games', [GameController::class, 'relatedGames'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.related-games');

                Route::get('/related-live-action', [RelatedLiveActionController::class, 'indexForGame'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.related-live-action');

                Route::get('/songs', [GameController::class, 'songs'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.songs');

                Route::get('/staff', [GameController::class, 'staff'])
                    ->name('.staff');

                Route::get('/studios', [GameController::class, 'studios'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.studios');

                Route::get('/more-by-studio', [GameController::class, 'moreByStudio'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.more-by-studio');

                Route::post('/rate', [GameController::class, 'rate'])
                    ->middleware(['auth.kurozora', 'user.not-timed-out'])
                    ->name('.rate');

                Route::get('/reviews', [GameController::class, 'reviews'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.reviews');

                Route::prefix('parentalguide')
                    ->name('.parentalguide')
                    ->group(function () {
                        Route::get('/', [ParentalGuideController::class, 'indexForGame'])
                            ->middleware('auth.kurozora:optional')
                            ->name('.index');

                        Route::post('/', [ParentalGuideController::class, 'storeForGame'])
                            ->middleware(['auth.kurozora', 'user.not-timed-out'])
                            ->name('.store');
                    });
            });
    });
