<?php

use App\Http\Controllers\API\v1\LibraryCardController;
use App\Http\Controllers\API\v1\LibraryController;
use App\Http\Controllers\API\v1\LibraryEmbedController;
use App\Http\Controllers\API\v1\MeController;

Route::prefix('/library')
    ->middleware(['auth.kurozora', 'throttle:api.library'])
    ->name('.library')
    ->group(function () {
        Route::get('/', [MeController::class, 'getLibrary'])
            ->name('.index');

        Route::post('/', [LibraryController::class, 'create'])
            ->name('.create');

        Route::get('/card/titles', [LibraryCardController::class, 'titles'])
            ->name('.card.titles');

        Route::post('/card/update', [LibraryCardController::class, 'update'])
            ->name('.card.update');

        Route::delete('/clear', [LibraryController::class, 'clearLibrary'])
            ->name('.clear');

        Route::post('/delete', [LibraryController::class, 'delete'])
            ->name('.delete');

        Route::prefix('/embeds')
            ->name('.embeds')
            ->group(function () {
                Route::get('/', [LibraryEmbedController::class, 'index'])
                    ->name('.index');

                Route::post('/', [LibraryEmbedController::class, 'create'])
                    ->name('.create');

                Route::prefix('{libraryEmbed}')
                    ->group(function () {
                        Route::get('/', [LibraryEmbedController::class, 'details'])
                            ->can('view', 'libraryEmbed')
                            ->name('.details');

                        Route::post('/update', [LibraryEmbedController::class, 'update'])
                            ->can('update', 'libraryEmbed')
                            ->name('.update');

                        Route::post('/delete', [LibraryEmbedController::class, 'delete'])
                            ->can('delete', 'libraryEmbed')
                            ->name('.delete');
                    });
            });

        Route::post('/import', [LibraryController::class, 'import'])
            ->name('.import');

        Route::post('/merge', [LibraryController::class, 'merge'])
            ->name('.merge');

        Route::post('/sync', [LibraryController::class, 'sync'])
            ->name('.sync');

        Route::post('/update', [LibraryController::class, 'update'])
            ->name('.update');
    });
