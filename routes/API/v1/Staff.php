<?php

use App\Http\Controllers\API\v1\StaffRoleController;
use App\Http\Controllers\API\v1\SuggestionController;

Route::prefix('/staff')
    ->name('.staff')
    ->middleware(['cache.headers:private;no_cache;etag', 'auth.kurozora'])
    ->group(function () {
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

                Route::post('/{user}', [StaffRoleController::class, 'update'])
                    ->name('.update');

                Route::post('/{user}/reinstate', [StaffRoleController::class, 'reinstate'])
                    ->name('.reinstate');
            });
    });
