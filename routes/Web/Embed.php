<?php

use App\Http\Controllers\Web\EmbedController;
use App\Http\Controllers\Web\OEmbedController;

Route::prefix('/oembed')
    ->name('oembed')
    ->middleware(['headers.http-accept:json'])
    ->group(function () {
        Route::get('/', [OEmbedController::class, 'show']);
    });

Route::prefix('/embed')
    ->name('embed')
    ->middleware(['headers.http-csp'])
    ->group(function () {
        Route::prefix('/episodes/{episode}')
            ->group(function () {
                Route::get('/', [EmbedController::class, 'episode'])
                    ->name('.episodes');
            });

        Route::prefix('/songs/{song}')
            ->group(function () {
                Route::get('/', [EmbedController::class, 'song'])
                    ->name('.songs');
            });

        Route::prefix('/cards/{item}')
            ->group(function () {
                Route::get('/', [EmbedController::class, 'card'])
                    ->name('.cards');
            });

        Route::get('/library/{libraryEmbed}.json', [EmbedController::class, 'libraryJson'])
            ->name('.library.json');

        Route::prefix('/library/{libraryEmbed}')
            ->group(function () {
                Route::get('/', [EmbedController::class, 'library'])
                    ->name('.library');

                Route::get('/card.svg', [EmbedController::class, 'libraryCard'])
                    ->name('.library.card');
            });
    });

