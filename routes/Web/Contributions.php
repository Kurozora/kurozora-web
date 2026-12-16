<?php

use App\Http\Controllers\Web\EntryEditController;

Route::prefix('/contributions')
    ->middleware(['auth'])
    ->name('contributions')
    ->group(function () {
        Route::view('/review', 'contributions.review')
            ->middleware('can:review-contributions')
            ->name('.review');

        Route::prefix('/new')
            ->middleware('can:contribute')
            ->name('.create')
            ->group(function () {
                Route::get('/anime', [EntryEditController::class, 'createAnime'])
                    ->name('.anime');

                Route::get('/manga', [EntryEditController::class, 'createManga'])
                    ->name('.manga');

                Route::get('/games', [EntryEditController::class, 'createGame'])
                    ->name('.games');

                Route::get('/people', [EntryEditController::class, 'createPerson'])
                    ->name('.people');

                Route::get('/characters', [EntryEditController::class, 'createCharacter'])
                    ->name('.characters');
            });
    });
