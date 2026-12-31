<?php

use App\Enums\ParentalGuideCategory;
use App\Enums\UserLibraryKind;
use App\Http\Controllers\Web\BrowseController;
use App\Http\Controllers\Web\CatalogController;
use App\Http\Controllers\Web\MangaController;
use App\Http\Controllers\Web\ParentalGuideController;
use App\Http\Controllers\Web\ReviewController;
use App\Http\Controllers\Web\SectionController;
use App\Http\Controllers\Web\TitleCastController;
use App\Http\Controllers\Web\TitleEditController;
use App\Http\Controllers\Web\TitleHistoryController;
use App\Http\Controllers\Web\TitleLockController;
use App\Http\Controllers\Web\TitleRelationController;
use App\Http\Controllers\Web\TitleStaffController;
use App\Http\Controllers\Web\TitleStudioController;
use App\Http\Middleware\RedirectToTitleKind;
use App\Models\Manga;

Route::prefix('/novels')
    ->name('novels')
    ->group(function () {
        Route::get('/', [CatalogController::class, 'index'])
            ->defaults('kind', UserLibraryKind::Novel)
            ->name('.index');

        Route::get('/adapted', [CatalogController::class, 'adapted'])
            ->defaults('kind', UserLibraryKind::Novel)
            ->name('.adapted');

        Route::get('/adapted/random', [CatalogController::class, 'randomAdapted'])
            ->defaults('kind', UserLibraryKind::Novel)
            ->name('.adapted.random');

        Route::prefix('/upcoming')
            ->name('.upcoming')
            ->group(function () {
                Route::get('/', [BrowseController::class, 'upcoming'])
                    ->defaults('kind', UserLibraryKind::Novel)
                    ->name('.index');

                Route::get('/random', [BrowseController::class, 'randomUpcoming'])
                    ->defaults('kind', UserLibraryKind::Novel)
                    ->name('.random');
            });

        Route::prefix('/continuing')
            ->name('.continuing')
            ->group(function () {
                Route::get('/', [BrowseController::class, 'continuing'])
                    ->defaults('kind', UserLibraryKind::Novel)
                    ->name('.index');

                Route::get('/random', [BrowseController::class, 'randomContinuing'])
                    ->defaults('kind', UserLibraryKind::Novel)
                    ->name('.random');
            });

        Route::prefix('/seasons')
            ->name('.seasons')
            ->group(function () {
                Route::get('/', function () {
                    return to_route('novels.seasons.year.season', [now()->year, season_of_year()->key]);
                })
                    ->name('.index');

                Route::get('/archive', [BrowseController::class, 'archive'])
                    ->defaults('kind', UserLibraryKind::Novel)
                    ->name('.archive');

                Route::prefix('/{year}')
                    ->name('.year')
                    ->group(function () {
                        Route::get('/', function ($year) {
                            return to_route('novels.seasons.year.season', [$year, season_of_year()->key]);
                        })
                            ->name('.index');

                        Route::get('/{season}', [BrowseController::class, 'seasons'])
                            ->defaults('kind', UserLibraryKind::Novel)
                            ->name('.season');

                        Route::get('/{season}/section', [SectionController::class, 'browseSeason'])
                            ->defaults('kind', UserLibraryKind::Novel)
                            ->middleware('auth')
                            ->name('.season.section');
                    });
            });

        Route::prefix('{manga}')
            ->middleware(RedirectToTitleKind::class)
            ->group(function () {
                Route::get('/', [MangaController::class, 'show'])
                    ->name('.details');

                Route::get('/sections/{section}', [SectionController::class, 'manga'])
                    ->where('section', 'cast|staff|studios|more-by-studio|related-manga|related-anime|related-games|related-live-action|reviews')
                    ->middleware('auth')
                    ->name('.section');

                Route::get('/cast', [TitleCastController::class, 'index'])
                    ->defaults('kind', UserLibraryKind::Novel)
                    ->name('.cast');

                Route::get('/edit', [TitleEditController::class, 'manga'])
                    ->middleware(['auth', 'can:contribute'])
                    ->withTrashed()
                    ->name('.edit');

                Route::get('/history', [TitleHistoryController::class, 'index'])
                    ->defaults('kind', UserLibraryKind::Novel)
                    ->middleware(['auth', 'can:edit-catalog'])
                    ->withTrashed()
                    ->name('.history');

                Route::get('/locks', [TitleLockController::class, 'manga'])
                    ->middleware(['auth', 'can:edit-catalog'])
                    ->name('.locks');

                Route::get('/parentalguide', [ParentalGuideController::class, 'index'])
                    ->defaults('kind', UserLibraryKind::Novel)
                    ->name('.parentalguide');

                Route::get('/parentalguide/{category}', [ParentalGuideController::class, 'category'])
                    ->defaults('kind', UserLibraryKind::Novel)
                    ->whereIn('category', ParentalGuideCategory::slugs())
                    ->name('.parentalguide.category');

                Route::get('/related-games', [TitleRelationController::class, 'games'])
                    ->defaults('kind', UserLibraryKind::Novel)
                    ->name('.related-games');

                Route::get('/related-live-action', [TitleRelationController::class, 'liveAction'])
                    ->defaults('kind', UserLibraryKind::Novel)
                    ->name('.related-live-action');

                Route::get('/related-mangas', [TitleRelationController::class, 'manga'])
                    ->defaults('kind', UserLibraryKind::Novel)
                    ->name('.related-mangas');

                Route::get('/related-anime', [TitleRelationController::class, 'anime'])
                    ->defaults('kind', UserLibraryKind::Novel)
                    ->name('.related-anime');

                Route::get('/related-shows', function (Manga $manga) {
                    return redirect()->route('novels.related-anime', $manga, 301);
                })
                    ->name('.related-shows');

                Route::get('/reviews', [ReviewController::class, 'manga'])
                    ->name('.reviews');

                Route::get('/staff', [TitleStaffController::class, 'index'])
                    ->defaults('kind', UserLibraryKind::Novel)
                    ->name('.staff');

                Route::get('/studios', [TitleStudioController::class, 'index'])
                    ->defaults('kind', UserLibraryKind::Novel)
                    ->name('.studios');
            });
    });
