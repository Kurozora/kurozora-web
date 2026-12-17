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

                Route::get('/studios', [EntryEditController::class, 'createStudio'])
                    ->name('.studios');

                Route::get('/genres', [EntryEditController::class, 'createGenre'])
                    ->middleware('can:edit-catalog')
                    ->name('.genres');

                Route::get('/themes', [EntryEditController::class, 'createTheme'])
                    ->middleware('can:edit-catalog')
                    ->name('.themes');

                Route::get('/songs', [EntryEditController::class, 'createSong'])
                    ->name('.songs');

                Route::get('/tags', [EntryEditController::class, 'createTag'])
                    ->name('.tags');

                Route::get('/franchises', [EntryEditController::class, 'createFranchise'])
                    ->name('.franchises');

                Route::get('/staff-roles', [EntryEditController::class, 'createStaffRole'])
                    ->middleware('can:edit-catalog')
                    ->name('.staff-roles');

                Route::get('/languages', [EntryEditController::class, 'createLanguage'])
                    ->middleware('can:edit-catalog')
                    ->name('.languages');

                Route::get('/platforms', [EntryEditController::class, 'createPlatform'])
                    ->middleware('can:edit-catalog')
                    ->name('.platforms');

                Route::get('/players', [EntryEditController::class, 'createPlayer'])
                    ->middleware('can:manage-providers')
                    ->name('.players');

                Route::get('/providers', [EntryEditController::class, 'createProvider'])
                    ->middleware('can:manage-providers')
                    ->name('.providers');
            });
    });
