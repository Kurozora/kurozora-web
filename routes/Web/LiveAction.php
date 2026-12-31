<?php

use App\Enums\ParentalGuideCategory;
use App\Enums\UserLibraryKind;
use App\Http\Controllers\Web\BrowseController;
use App\Http\Controllers\Web\CatalogController;
use App\Http\Controllers\Web\LiveActionController;
use App\Http\Controllers\Web\ParentalGuideController;
use App\Http\Controllers\Web\ReviewController;
use App\Http\Controllers\Web\SectionController;
use App\Http\Controllers\Web\TitleCastController;
use App\Http\Controllers\Web\TitleEditController;
use App\Http\Controllers\Web\TitleHistoryController;
use App\Http\Controllers\Web\TitleLockController;
use App\Http\Controllers\Web\TitleRelationController;
use App\Http\Controllers\Web\TitleSongController;
use App\Http\Controllers\Web\TitleStaffController;
use App\Http\Controllers\Web\TitleStudioController;

Route::prefix('/live-action')
    ->name('live-action')
    ->group(function () {
        Route::get('/', [CatalogController::class, 'index'])
            ->defaults('kind', UserLibraryKind::LiveAction)
            ->name('.index');

        Route::get('/trailers', [CatalogController::class, 'trailers'])
            ->defaults('kind', UserLibraryKind::LiveAction)
            ->name('.trailers');

        Route::get('/trailers/random', [CatalogController::class, 'randomTrailer'])
            ->defaults('kind', UserLibraryKind::LiveAction)
            ->name('.trailers.random');

        Route::prefix('/upcoming')
            ->name('.upcoming')
            ->group(function () {
                Route::get('/', [BrowseController::class, 'upcoming'])
                    ->defaults('kind', UserLibraryKind::LiveAction)
                    ->name('.index');

                Route::get('/random', [BrowseController::class, 'randomUpcoming'])
                    ->defaults('kind', UserLibraryKind::LiveAction)
                    ->name('.random');
            });

        Route::prefix('/seasons')
            ->name('.seasons')
            ->group(function () {
                Route::get('/', function () {
                    return to_route('live-action.seasons.year.season', [now()->year, season_of_year()->key]);
                })
                    ->name('.index');

                Route::get('/archive', [BrowseController::class, 'archive'])
                    ->defaults('kind', UserLibraryKind::LiveAction)
                    ->name('.archive');

                Route::prefix('/{year}')
                    ->name('.year')
                    ->group(function () {
                        Route::get('/', function ($year) {
                            return to_route('live-action.seasons.year.season', [$year, season_of_year()->key]);
                        })
                            ->name('.index');

                        Route::get('/{season}', [BrowseController::class, 'seasons'])
                            ->defaults('kind', UserLibraryKind::LiveAction)
                            ->name('.season');

                        Route::get('/{season}/section', [SectionController::class, 'browseSeason'])
                            ->defaults('kind', UserLibraryKind::LiveAction)
                            ->middleware('auth')
                            ->name('.season.section');
                    });
            });

        Route::prefix('{liveAction}')
            ->group(function () {
                Route::get('/', [LiveActionController::class, 'show'])
                    ->name('.details');

                Route::get('/sections/{section}', [SectionController::class, 'liveAction'])
                    ->where('section', 'cast|staff|songs|studios|more-by-studio|related-live-action|related-anime|related-manga|related-games|reviews')
                    ->middleware('auth')
                    ->name('.section');

                Route::get('/cast', [TitleCastController::class, 'index'])
                    ->defaults('kind', UserLibraryKind::LiveAction)
                    ->name('.cast');

                Route::get('/edit', [TitleEditController::class, 'liveAction'])
                    ->middleware(['auth', 'can:contribute'])
                    ->withTrashed()
                    ->name('.edit');

                Route::get('/history', [TitleHistoryController::class, 'index'])
                    ->defaults('kind', UserLibraryKind::LiveAction)
                    ->middleware(['auth', 'can:edit-catalog'])
                    ->withTrashed()
                    ->name('.history');

                Route::get('/locks', [TitleLockController::class, 'liveAction'])
                    ->middleware(['auth', 'can:edit-catalog'])
                    ->name('.locks');

                Route::get('/parentalguide', [ParentalGuideController::class, 'index'])
                    ->defaults('kind', UserLibraryKind::LiveAction)
                    ->name('.parentalguide');

                Route::get('/parentalguide/{category}', [ParentalGuideController::class, 'category'])
                    ->defaults('kind', UserLibraryKind::LiveAction)
                    ->whereIn('category', ParentalGuideCategory::slugs())
                    ->name('.parentalguide.category');

                Route::get('/related-live-action', [TitleRelationController::class, 'liveAction'])
                    ->defaults('kind', UserLibraryKind::LiveAction)
                    ->name('.related-live-action');

                Route::get('/related-anime', [TitleRelationController::class, 'anime'])
                    ->defaults('kind', UserLibraryKind::LiveAction)
                    ->name('.related-anime');

                Route::get('/related-mangas', [TitleRelationController::class, 'manga'])
                    ->defaults('kind', UserLibraryKind::LiveAction)
                    ->name('.related-mangas');

                Route::get('/related-games', [TitleRelationController::class, 'games'])
                    ->defaults('kind', UserLibraryKind::LiveAction)
                    ->name('.related-games');

                Route::get('/reviews', [ReviewController::class, 'liveAction'])
                    ->name('.reviews');

                Route::get('/songs', [TitleSongController::class, 'index'])
                    ->defaults('kind', UserLibraryKind::LiveAction)
                    ->name('.songs');

                Route::get('/staff', [TitleStaffController::class, 'index'])
                    ->defaults('kind', UserLibraryKind::LiveAction)
                    ->name('.staff');

                Route::get('/studios', [TitleStudioController::class, 'index'])
                    ->defaults('kind', UserLibraryKind::LiveAction)
                    ->name('.studios');
            });
    });
