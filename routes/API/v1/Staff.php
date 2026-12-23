<?php

use App\Enums\MediaCollection;
use App\Http\Controllers\API\v1\ReviewController;
use App\Http\Controllers\API\v1\StaffAccountController;
use App\Http\Controllers\API\v1\StaffAppealController;
use App\Http\Controllers\API\v1\StaffAppStoreEventController;
use App\Http\Controllers\API\v1\StaffCatalogToolController;
use App\Http\Controllers\API\v1\StaffContentController;
use App\Http\Controllers\API\v1\StaffContributorController;
use App\Http\Controllers\API\v1\StaffImportController;
use App\Http\Controllers\API\v1\StaffLogController;
use App\Http\Controllers\API\v1\StaffLookupController;
use App\Http\Controllers\API\v1\StaffModerationController;
use App\Http\Controllers\API\v1\StaffReconciliationController;
use App\Http\Controllers\API\v1\StaffReportController;
use App\Http\Controllers\API\v1\StaffRoleController;
use App\Http\Controllers\API\v1\SuggestionController;
use App\Http\Controllers\API\v1\TitleDeletionController;
use App\Services\ModerationService;
use App\Services\StaffCatalogService;
use App\Services\StaffContentService;
use App\Services\StaffLookupService;

Route::prefix('/staff')
    ->name('.staff')
    ->middleware(['cache.headers:private;no_cache;etag', 'auth.kurozora'])
    ->group(function () {
        Route::prefix('/review')
            ->name('.review')
            ->middleware('can:edit-catalog')
            ->group(function () {
                Route::get('/', [ReviewController::class, 'index'])
                    ->name('.index');

                Route::prefix('{contribution}')
                    ->middleware('user.not-timed-out')
                    ->group(function () {
                        Route::post('/approve', [ReviewController::class, 'approve'])
                            ->name('.approve');

                        Route::post('/reject', [ReviewController::class, 'reject'])
                            ->name('.reject');
                    });
            });

        Route::prefix('/users')
            ->name('.users')
            ->middleware('can:use-staff-tools')
            ->group(function () {
                Route::get('/', [StaffAccountController::class, 'index'])
                    ->name('.index');

                Route::get('/{user}', [StaffAccountController::class, 'show'])
                    ->whereNumber('user')
                    ->name('.show');

                Route::prefix('/{user}')
                    ->whereNumber('user')
                    ->middleware(['can:administer', 'user.not-timed-out'])
                    ->group(function () {
                        Route::post('/account', [StaffAccountController::class, 'update'])
                            ->name('.account');

                        Route::post('/password-reset', [StaffAccountController::class, 'sendPasswordReset'])
                            ->name('.password-reset');

                        Route::delete('/images/{collection}', [StaffAccountController::class, 'removeImage'])
                            ->whereIn('collection', [MediaCollection::Profile, MediaCollection::Banner])
                            ->name('.images.destroy');

                        Route::post('/achievements/{achievement}', [StaffAccountController::class, 'grantAchievement'])
                            ->whereNumber('achievement')
                            ->name('.achievements.store');

                        Route::delete('/achievements/{achievement}', [StaffAccountController::class, 'revokeAchievement'])
                            ->whereNumber('achievement')
                            ->name('.achievements.destroy');
                    });
            });

        Route::prefix('/users/{user}')
            ->name('.users')
            ->group(function () {
                Route::get('/contributions', [StaffContributorController::class, 'contributions'])
                    ->middleware('can:edit-catalog')
                    ->name('.contributions');

                Route::get('/rollback-preview', [StaffContributorController::class, 'rollbackPreview'])
                    ->middleware('can:edit-catalog')
                    ->name('.rollback-preview');

                Route::middleware('user.not-timed-out')
                    ->group(function () {
                        Route::post('/rollback', [StaffContributorController::class, 'rollback'])
                            ->middleware('can:edit-catalog')
                            ->name('.rollback');

                        Route::post('/freeze', [StaffContributorController::class, 'freeze'])
                            ->middleware('can:administer')
                            ->name('.freeze');

                        Route::post('/contributor-tier/reset', [StaffContributorController::class, 'resetTier'])
                            ->middleware('can:moderate')
                            ->name('.contributor-tier.reset');
                    });
            });

        Route::prefix('/imports')
            ->name('.imports')
            ->middleware('can:edit-catalog')
            ->group(function () {
                Route::get('/', [StaffImportController::class, 'index'])
                    ->name('.index');

                Route::get('/runs', [StaffImportController::class, 'runs'])
                    ->name('.runs');

                Route::post('/{import}', [StaffImportController::class, 'start'])
                    ->middleware('user.not-timed-out')
                    ->name('.start');
            });

        Route::get('/lookups/{kind}', [StaffLookupController::class, 'lookups'])
            ->whereIn('kind', array_keys(StaffLookupService::KINDS))
            ->middleware('can:edit-catalog')
            ->name('.lookups');

        Route::prefix('/reconciliation')
            ->name('.reconciliation')
            ->middleware('can:manage-store')
            ->group(function () {
                Route::get('/runs', [StaffReconciliationController::class, 'runs'])
                    ->name('.runs');

                Route::get('/runs/{run}', [StaffReconciliationController::class, 'show'])
                    ->name('.runs.show');

                Route::get('/runs/{run}/impacts', [StaffReconciliationController::class, 'impacts'])
                    ->name('.runs.impacts');

                Route::get('/runs/{run}/rows', [StaffReconciliationController::class, 'rows'])
                    ->name('.runs.rows');

                Route::post('/impacts/{impact}/apply', [StaffReconciliationController::class, 'apply'])
                    ->name('.impacts.apply');
            });

        Route::prefix('/log')
            ->name('.log')
            ->middleware('can:administer')
            ->group(function () {
                Route::get('/', [StaffLogController::class, 'index'])
                    ->name('.index');

                Route::get('/actions', [StaffLogController::class, 'actions'])
                    ->name('.actions');
            });

        Route::prefix('/content')
            ->name('.content')
            ->middleware('can:use-staff-tools')
            ->group(function () {
                Route::prefix('/app-store-events')
                    ->name('.app-store-events')
                    ->middleware('can:manage-store')
                    ->group(function () {
                        Route::get('/new', [StaffAppStoreEventController::class, 'create'])
                            ->name('.create');

                        Route::get('/anime', [StaffAppStoreEventController::class, 'anime'])
                            ->name('.anime');

                        Route::post('/', [StaffAppStoreEventController::class, 'store'])
                            ->name('.store');

                        Route::get('/{id}', [StaffAppStoreEventController::class, 'show'])
                            ->whereNumber('id')
                            ->name('.show');
                    });

                Route::get('/kotodama-puzzles/scheduled-word', [StaffContentController::class, 'scheduledWord'])
                    ->middleware('can:administer')
                    ->name('.kotodama-puzzles.scheduled-word');

                Route::put('/explore-categories/{id}/position', [StaffContentController::class, 'move'])
                    ->whereNumber('id')
                    ->middleware('can:administer')
                    ->name('.explore-categories.position');

                Route::get('/{kind}', [StaffContentController::class, 'index'])
                    ->whereIn('kind', array_keys(StaffContentService::KINDS))
                    ->name('.index');

                Route::prefix('/{kind}')
                    ->whereIn('kind', array_keys(StaffContentService::FORMS))
                    ->group(function () {
                        Route::get('/new', [StaffContentController::class, 'create'])
                            ->name('.create');

                        Route::post('/', [StaffContentController::class, 'store'])
                            ->name('.store');

                        Route::get('/matches', [StaffContentController::class, 'matches'])
                            ->name('.matches');

                        Route::get('/{id}', [StaffContentController::class, 'show'])
                            ->whereNumber('id')
                            ->name('.show');

                        Route::post('/{id}', [StaffContentController::class, 'update'])
                            ->whereNumber('id')
                            ->name('.update');

                        Route::delete('/{id}', [StaffContentController::class, 'destroy'])
                            ->whereNumber('id')
                            ->name('.destroy');
                    });
            });

        Route::get('/episode-counts', [StaffCatalogToolController::class, 'episodeCounts'])
            ->middleware('can:edit-catalog')
            ->name('.episode-counts');

        Route::prefix('/tv-ratings')
            ->name('.tv-ratings')
            ->middleware('can:edit-catalog')
            ->group(function () {
                Route::get('/', [StaffCatalogToolController::class, 'tvRatings'])
                    ->name('.index');

                Route::prefix('{kind}')
                    ->whereIn('kind', StaffCatalogService::TV_RATING_KINDS)
                    ->group(function () {
                        Route::get('/', [StaffCatalogToolController::class, 'tvRatingTitles'])
                            ->name('.titles');

                        Route::post('/', [StaffCatalogToolController::class, 'applyTvRating'])
                            ->middleware('user.not-timed-out')
                            ->name('.apply');
                    });
            });

        Route::get('/deleted', [TitleDeletionController::class, 'index'])
            ->middleware('can:administer')
            ->name('.deleted');

        Route::prefix('/reports')
            ->name('.reports')
            ->middleware('can:moderate')
            ->group(function () {
                Route::get('/', [StaffReportController::class, 'index'])
                    ->name('.index');

                Route::prefix('{kind}/{item}')
                    ->whereIn('kind', array_keys(ModerationService::KINDS))
                    ->whereNumber('item')
                    ->middleware('user.not-timed-out')
                    ->group(function () {
                        Route::post('/dismiss', [StaffReportController::class, 'dismiss'])
                            ->name('.dismiss');

                        Route::post('/remove', [StaffReportController::class, 'remove'])
                            ->name('.remove');
                    });
            });

        Route::prefix('/moderation/{kind}')
            ->name('.moderation')
            ->whereIn('kind', array_keys(ModerationService::KINDS))
            ->middleware('can:moderate')
            ->group(function () {
                Route::get('/', [StaffModerationController::class, 'index'])
                    ->name('.index');

                Route::prefix('{item}')
                    ->whereNumber('item')
                    ->middleware('user.not-timed-out')
                    ->group(function () {
                        Route::delete('/', [StaffModerationController::class, 'destroy'])
                            ->name('.destroy');

                        Route::post('/text', [StaffModerationController::class, 'text'])
                            ->name('.text');

                        Route::post('/flags', [StaffModerationController::class, 'flags'])
                            ->name('.flags');
                    });
            });

        Route::prefix('/appeals')
            ->name('.appeals')
            ->middleware('can:moderate')
            ->group(function () {
                Route::get('/', [StaffAppealController::class, 'index'])
                    ->name('.index');

                Route::prefix('{appeal}')
                    ->whereNumber('appeal')
                    ->middleware('user.not-timed-out')
                    ->group(function () {
                        Route::delete('/', [StaffAppealController::class, 'destroy'])
                            ->name('.destroy');

                        Route::post('/answer', [StaffAppealController::class, 'answer'])
                            ->name('.answer');
                    });
            });

        Route::prefix('/suggestions')
            ->name('.suggestions')
            ->middleware('can:edit-catalog')
            ->group(function () {
                Route::get('/', [SuggestionController::class, 'index'])
                    ->name('.index');

                Route::prefix('{contributionChange}')
                    ->middleware('user.not-timed-out')
                    ->group(function () {
                        Route::post('/accept', [SuggestionController::class, 'accept'])
                            ->name('.accept');

                        Route::post('/dismiss', [SuggestionController::class, 'dismiss'])
                            ->name('.dismiss');
                    });
            });

        Route::prefix('/roles')
            ->name('.roles')
            ->middleware('can:manage-roles')
            ->group(function () {
                Route::get('/', [StaffRoleController::class, 'index'])
                    ->name('.index');

                Route::get('/{user}', [StaffRoleController::class, 'show'])
                    ->whereNumber('user')
                    ->name('.show');

                Route::post('/{user}', [StaffRoleController::class, 'update'])
                    ->name('.update');

                Route::post('/{user}/reinstate', [StaffRoleController::class, 'reinstate'])
                    ->name('.reinstate');
            });
    });
