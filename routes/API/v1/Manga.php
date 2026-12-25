<?php

use App\Enums\UserLibraryKind;
use App\Http\Controllers\API\v1\HistoryController;
use App\Http\Controllers\API\v1\MangaCatalogController;
use App\Http\Controllers\API\v1\MangaController;
use App\Http\Controllers\API\v1\MangaDeletionController;
use App\Http\Controllers\API\v1\MangaEditingController;
use App\Http\Controllers\API\v1\MangaMergeController;
use App\Http\Controllers\API\v1\MuseumController;
use App\Http\Controllers\API\v1\ParentalGuideController;
use App\Http\Controllers\API\v1\RelatedLiveActionController;
use App\Http\Controllers\API\v1\TitleBrowseController;
use App\Http\Controllers\API\v1\TitlePollController;

Route::prefix('/manga')
    ->name('.manga')
    ->middleware('cache.headers:private;no_cache;etag')
    ->group(function () {
        Route::get('/', [MangaController::class, 'index'])
            ->middleware('auth.kurozora:optional')
            ->defaults('kind', UserLibraryKind::Manga)
            ->name('.index');

        Route::get('/upcoming', [MangaController::class, 'upcoming'])
            ->middleware('auth.kurozora:optional')
            ->defaults('kind', UserLibraryKind::Manga)
            ->name('.upcoming');

        Route::get('/upcoming/random', [TitleBrowseController::class, 'randomUpcoming'])
            ->middleware('auth.kurozora:optional')
            ->defaults('kind', UserLibraryKind::Manga)
            ->name('.upcoming.random');

        Route::get('/continuing', [TitleBrowseController::class, 'continuing'])
            ->middleware('auth.kurozora:optional')
            ->defaults('kind', UserLibraryKind::Manga)
            ->name('.continuing');

        Route::get('/continuing/random', [TitleBrowseController::class, 'randomContinuing'])
            ->middleware('auth.kurozora:optional')
            ->defaults('kind', UserLibraryKind::Manga)
            ->name('.continuing.random');

        Route::get('/adapted', [MangaController::class, 'adapted'])
            ->middleware('auth.kurozora:optional')
            ->defaults('kind', UserLibraryKind::Manga)
            ->name('.adapted');

        Route::get('/adapted/random', [TitleBrowseController::class, 'randomAdapted'])
            ->middleware('auth.kurozora:optional')
            ->defaults('kind', UserLibraryKind::Manga)
            ->name('.adapted.random');

        Route::get('/seasons', [MangaController::class, 'browseSeason'])
            ->middleware('auth.kurozora:optional')
            ->defaults('kind', UserLibraryKind::Manga)
            ->name('.seasons');

        Route::get('/museum', [MuseumController::class, 'index'])
            ->middleware('auth.kurozora:optional')
            ->defaults('kind', UserLibraryKind::Manga)
            ->name('.museum');

        Route::get('/museum/{year}', [MuseumController::class, 'year'])
            ->middleware('auth.kurozora:optional')
            ->defaults('kind', UserLibraryKind::Manga)
            ->whereNumber('year')
            ->name('.museum.year');

        Route::prefix('{manga}')
            ->group(function () {
                Route::get('/', [MangaController::class, 'view'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.view');

                Route::get('/characters', [MangaController::class, 'characters'])
                    ->name('.characters');

                Route::get('/gallery', [MangaController::class, 'gallery'])
                    ->name('.gallery');

                Route::get('/editorial', [MangaController::class, 'editorial'])
                    ->name('.editorial');

                Route::get('/history', [HistoryController::class, 'manga'])
                    ->middleware(['auth.kurozora', 'can:edit-catalog'])
                    ->withTrashed()
                    ->name('.history');

                Route::middleware(['auth.kurozora', 'can:contribute'])
                    ->group(function () {
                        Route::get('/edit', [MangaEditingController::class, 'edit'])
                            ->name('.edit');

                        Route::get('/edit/search', [MangaEditingController::class, 'search'])
                            ->name('.edit.search');

                        Route::get('/edit/row', [MangaEditingController::class, 'describeRow'])
                            ->name('.edit.row');

                        Route::post('/edit', [MangaEditingController::class, 'update'])
                            ->middleware('user.not-timed-out')
                            ->name('.update');

                        Route::post('/edit/images', [MangaEditingController::class, 'stageImage'])
                            ->middleware('user.not-timed-out')
                            ->name('.edit.images');

                        Route::delete('/edit/images/{upload}', [MangaEditingController::class, 'removeStagedImage'])
                            ->name('.edit.images.destroy');
                    });

                Route::middleware(['auth.kurozora', 'can:edit-catalog'])
                    ->group(function () {
                        Route::get('/locks', [MangaEditingController::class, 'locks'])
                            ->name('.locks');

                        Route::get('/refresh', [MangaEditingController::class, 'refreshSources'])
                            ->name('.refresh.sources');

                        Route::get('/locks/fields', [MangaEditingController::class, 'lockableFields'])
                            ->name('.locks.fields');

                        Route::middleware('user.not-timed-out')
                            ->group(function () {
                                Route::post('/history/{contributionChange}/revert', [MangaEditingController::class, 'revert'])
                                    ->name('.history.revert');

                                Route::post('/refresh', [MangaEditingController::class, 'refresh'])
                                    ->name('.refresh');

                                Route::post('/locks', [MangaEditingController::class, 'lock'])
                                    ->name('.locks.store');

                                Route::post('/locks/{fieldLock}/release', [MangaEditingController::class, 'releaseLock'])
                                    ->name('.locks.release');
                            });
                    });

                Route::middleware(['auth.kurozora', 'can:administer', 'user.not-timed-out'])
                    ->group(function () {
                        Route::get('/delete', [MangaDeletionController::class, 'show'])
                            ->name('.delete.show');

                        Route::post('/delete', [MangaDeletionController::class, 'delete'])
                            ->name('.delete');

                        Route::post('/delete/cancel', [MangaDeletionController::class, 'cancel'])
                            ->name('.delete.cancel');

                        Route::post('/delete/approve', [MangaDeletionController::class, 'approve'])
                            ->name('.delete.approve');

                        Route::post('/restore', [MangaDeletionController::class, 'restore'])
                            ->withTrashed()
                            ->name('.restore');

                        Route::get('/merge', [MangaMergeController::class, 'show'])
                            ->name('.merge.show');

                        Route::get('/merge/plan', [MangaMergeController::class, 'plan'])
                            ->name('.merge.plan');

                        Route::post('/merge', [MangaMergeController::class, 'merge'])
                            ->name('.merge');

                        Route::post('/merge/cancel', [MangaMergeController::class, 'cancel'])
                            ->name('.merge.cancel');

                        Route::post('/merge/approve', [MangaMergeController::class, 'approve'])
                            ->name('.merge.approve');

                        Route::post('/merge/undo', [MangaMergeController::class, 'undo'])
                            ->withTrashed()
                            ->name('.merge.undo');
                    });

                Route::get('/cast', [MangaController::class, 'cast'])
                    ->name('.cast');

                Route::get('/volumes', [MangaCatalogController::class, 'volumes'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.volumes');

                Route::get('/chapters', [MangaCatalogController::class, 'chapters'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.chapters');

                Route::get('/languages', [MangaController::class, 'languages'])
                    ->name('.languages');

                Route::get('/polls', [TitlePollController::class, 'indexForManga'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.polls');

                Route::get('/related-shows', [MangaController::class, 'relatedShows'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.related-shows');

                Route::get('/related-literatures', [MangaController::class, 'relatedLiteratures'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.related-literatures');

                Route::get('/related-games', [MangaController::class, 'relatedGames'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.related-games');

                Route::get('/related-live-action', [RelatedLiveActionController::class, 'indexForManga'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.related-live-action');

                Route::get('/staff', [MangaController::class, 'staff'])
                    ->name('.staff');

                Route::get('/studios', [MangaController::class, 'studios'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.studios');

                Route::get('/more-by-studio', [MangaController::class, 'moreByStudio'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.more-by-studio');

                Route::prefix('rate')
                    ->middleware(['auth.kurozora', 'user.not-timed-out'])
                    ->group(function () {
                        Route::post('/', [MangaController::class, 'rate'])
                            ->name('.rate');

                        Route::delete('/', [MangaController::class, 'deleteRating'])
                            ->name('.delete-rating');
                    });

                Route::get('/reviews', [MangaController::class, 'reviews'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.reviews');

                Route::prefix('parentalguide')
                    ->name('.parentalguide')
                    ->group(function () {
                        Route::get('/', [ParentalGuideController::class, 'indexForManga'])
                            ->middleware('auth.kurozora:optional')
                            ->name('.index');

                        Route::post('/', [ParentalGuideController::class, 'storeForManga'])
                            ->middleware(['auth.kurozora', 'user.not-timed-out'])
                            ->name('.store');
                    });
            });
    });
