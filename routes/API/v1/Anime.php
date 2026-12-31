<?php

use App\Enums\UserLibraryKind;
use App\Http\Controllers\API\v1\AchievementController;
use App\Http\Controllers\API\v1\AnimeController;
use App\Http\Controllers\API\v1\AnimeEditingController;
use App\Http\Controllers\API\v1\MuseumController;
use App\Http\Controllers\API\v1\ParentalGuideController;
use App\Http\Controllers\API\v1\RelatedLiveActionController;
use App\Http\Controllers\API\v1\TitleBrowseController;
use App\Http\Controllers\API\v1\TitleDeletionController;
use App\Http\Controllers\API\v1\TitleMergeController;
use App\Http\Controllers\API\v1\TitlePollController;
use App\Http\Controllers\API\v1\TrailerController;

Route::prefix('/anime')
    ->name('.anime')
    ->middleware('cache.headers:private;no_cache;etag')
    ->group(function () {
        Route::get('/', [AnimeController::class, 'index'])
            ->middleware('auth.kurozora:optional')
            ->name('.index');

        Route::get('/mapping', [AnimeController::class, 'mapping'])
            ->withoutMiddleware('cache.headers:private;no_cache;etag')
            ->name('.mapping');

        Route::get('/upcoming', [AnimeController::class, 'upcoming'])
            ->middleware('auth.kurozora:optional')
            ->name('.upcoming');

        Route::get('/upcoming/random', [TitleBrowseController::class, 'randomUpcoming'])
            ->middleware('auth.kurozora:optional')
            ->defaults('kind', UserLibraryKind::Anime)
            ->name('.upcoming.random');

        Route::get('/continuing', [TitleBrowseController::class, 'continuing'])
            ->middleware('auth.kurozora:optional')
            ->defaults('kind', UserLibraryKind::Anime)
            ->name('.continuing');

        Route::get('/continuing/random', [TitleBrowseController::class, 'randomContinuing'])
            ->middleware('auth.kurozora:optional')
            ->defaults('kind', UserLibraryKind::Anime)
            ->name('.continuing.random');

        Route::get('/trailers', [TrailerController::class, 'index'])
            ->middleware('auth.kurozora:optional')
            ->defaults('kind', UserLibraryKind::Anime)
            ->name('.trailers');

        Route::get('/trailers/random', [TitleBrowseController::class, 'randomTrailer'])
            ->middleware('auth.kurozora:optional')
            ->defaults('kind', UserLibraryKind::Anime)
            ->name('.trailers.random');

        Route::get('/seasons', [AnimeController::class, 'browseSeason'])
            ->middleware('auth.kurozora:optional')
            ->name('.browse-seasons');

        Route::get('/museum', [MuseumController::class, 'index'])
            ->middleware('auth.kurozora:optional')
            ->defaults('kind', UserLibraryKind::Anime)
            ->name('.museum');

        Route::get('/museum/{year}', [MuseumController::class, 'year'])
            ->middleware('auth.kurozora:optional')
            ->defaults('kind', UserLibraryKind::Anime)
            ->whereNumber('year')
            ->name('.museum.year');

        Route::prefix('{anime}')
            ->group(function () {
                Route::get('/', [AnimeController::class, 'view'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.view');

                Route::post('/shake', [AchievementController::class, 'shake'])
                    ->middleware('auth.kurozora')
                    ->name('.shake');

                Route::get('/characters', [AnimeController::class, 'characters'])
                    ->name('.characters');

                Route::get('/editorial', [AnimeController::class, 'editorial'])
                    ->name('.editorial');

                Route::get('/history', [AnimeController::class, 'history'])
                    ->middleware(['auth.kurozora', 'can:edit-catalog'])
                    ->name('.history');

                Route::middleware(['auth.kurozora', 'can:contribute'])
                    ->group(function () {
                        Route::get('/edit', [AnimeEditingController::class, 'edit'])
                            ->name('.edit');

                        Route::get('/edit/search', [AnimeEditingController::class, 'search'])
                            ->name('.edit.search');

                        Route::get('/edit/row', [AnimeEditingController::class, 'describeRow'])
                            ->name('.edit.row');

                        Route::get('/seasons/new', [AnimeEditingController::class, 'newSeason'])
                            ->name('.seasons.new');

                        Route::post('/edit', [AnimeEditingController::class, 'update'])
                            ->middleware('user.not-timed-out')
                            ->name('.update');

                        Route::post('/edit/images', [AnimeEditingController::class, 'stageImage'])
                            ->middleware('user.not-timed-out')
                            ->name('.edit.images');

                        Route::delete('/edit/images/{upload}', [AnimeEditingController::class, 'removeStagedImage'])
                            ->name('.edit.images.destroy');

                        Route::post('/seasons', [AnimeEditingController::class, 'createSeason'])
                            ->middleware('user.not-timed-out')
                            ->name('.seasons.create');
                    });

                Route::middleware(['auth.kurozora', 'can:edit-catalog'])
                    ->group(function () {
                        Route::get('/locks', [AnimeEditingController::class, 'locks'])
                            ->name('.locks');

                        Route::get('/refresh', [AnimeEditingController::class, 'refreshSources'])
                            ->name('.refresh.sources');

                        Route::get('/locks/fields', [AnimeEditingController::class, 'lockableFields'])
                            ->name('.locks.fields');

                        Route::middleware('user.not-timed-out')
                            ->group(function () {
                                Route::post('/history/{contributionChange}/revert', [AnimeEditingController::class, 'revert'])
                                    ->name('.history.revert');

                                Route::post('/refresh', [AnimeEditingController::class, 'refresh'])
                                    ->name('.refresh');

                                Route::post('/locks', [AnimeEditingController::class, 'lock'])
                                    ->name('.locks.store');

                                Route::post('/locks/{fieldLock}/release', [AnimeEditingController::class, 'releaseLock'])
                                    ->name('.locks.release');
                            });
                    });

                Route::middleware(['auth.kurozora', 'can:administer', 'user.not-timed-out'])
                    ->group(function () {
                        Route::get('/delete', [TitleDeletionController::class, 'show'])
                            ->name('.delete.show');

                        Route::post('/delete', [TitleDeletionController::class, 'delete'])
                            ->name('.delete');

                        Route::post('/delete/cancel', [TitleDeletionController::class, 'cancel'])
                            ->name('.delete.cancel');

                        Route::post('/delete/approve', [TitleDeletionController::class, 'approve'])
                            ->name('.delete.approve');

                        Route::post('/restore', [TitleDeletionController::class, 'restore'])
                            ->withTrashed()
                            ->name('.restore');

                        Route::get('/merge', [TitleMergeController::class, 'show'])
                            ->name('.merge.show');

                        Route::get('/merge/plan', [TitleMergeController::class, 'plan'])
                            ->name('.merge.plan');

                        Route::post('/merge', [TitleMergeController::class, 'merge'])
                            ->name('.merge');

                        Route::post('/merge/cancel', [TitleMergeController::class, 'cancel'])
                            ->name('.merge.cancel');

                        Route::post('/merge/approve', [TitleMergeController::class, 'approve'])
                            ->name('.merge.approve');

                        Route::post('/merge/undo', [TitleMergeController::class, 'undo'])
                            ->withTrashed()
                            ->name('.merge.undo');
                    });

                Route::get('/cast', [AnimeController::class, 'cast'])
                    ->name('.cast');

                Route::get('/cast-languages', [AnimeController::class, 'castLanguages'])
                    ->name('.cast-languages');

                Route::get('/videos', [AnimeController::class, 'videos'])
                    ->name('.videos');

                Route::get('/languages', [AnimeController::class, 'languages'])
                    ->name('.languages');

                Route::get('/polls', [TitlePollController::class, 'indexForAnime'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.polls');

                Route::get('/related-shows', [AnimeController::class, 'relatedShows'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.related-shows');

                Route::get('/related-literatures', [AnimeController::class, 'relatedLiteratures'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.related-literatures');

                Route::get('/related-games', [AnimeController::class, 'relatedGames'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.related-games');

                Route::get('/related-live-action', [RelatedLiveActionController::class, 'indexForAnime'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.related-live-action');

                Route::get('/seasons', [AnimeController::class, 'seasons'])
                    ->name('.seasons');

                Route::get('/songs', [AnimeController::class, 'songs'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.songs');

                Route::get('/staff', [AnimeController::class, 'staff'])
                    ->name('.staff');

                Route::get('/studios', [AnimeController::class, 'studios'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.studios');

                Route::get('/more-by-studio', [AnimeController::class, 'moreByStudio'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.more-by-studio');

                Route::prefix('rate')
                    ->middleware(['auth.kurozora', 'user.not-timed-out'])
                    ->group(function () {
                        Route::post('/', [AnimeController::class, 'rate'])
                            ->name('.rate');

                        Route::delete('/', [AnimeController::class, 'deleteRating'])
                            ->name('.delete-rating');
                    });

                Route::get('/reviews', [AnimeController::class, 'reviews'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.reviews');

                Route::prefix('parentalguide')
                    ->name('.parentalguide')
                    ->group(function () {
                        Route::get('/', [ParentalGuideController::class, 'indexForAnime'])
                            ->middleware('auth.kurozora:optional')
                            ->name('.index');

                        Route::post('/', [ParentalGuideController::class, 'storeForAnime'])
                            ->middleware(['auth.kurozora', 'user.not-timed-out'])
                            ->name('.store');
                    });
            });
    });
