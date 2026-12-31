<?php

use App\Enums\UserLibraryKind;
use App\Http\Controllers\API\v1\MangaController;
use App\Http\Controllers\API\v1\MuseumController;
use App\Http\Controllers\API\v1\TitleBrowseController;

Route::prefix('/novels')
    ->name('.novels')
    ->middleware(['cache.headers:private;no_cache;etag', 'auth.kurozora:optional'])
    ->group(function () {
        Route::get('/', [MangaController::class, 'index'])
            ->defaults('kind', UserLibraryKind::Novel)
            ->name('.index');

        Route::get('/upcoming', [MangaController::class, 'upcoming'])
            ->defaults('kind', UserLibraryKind::Novel)
            ->name('.upcoming');

        Route::get('/upcoming/random', [TitleBrowseController::class, 'randomUpcoming'])
            ->defaults('kind', UserLibraryKind::Novel)
            ->name('.upcoming.random');

        Route::get('/continuing', [TitleBrowseController::class, 'continuing'])
            ->defaults('kind', UserLibraryKind::Novel)
            ->name('.continuing');

        Route::get('/continuing/random', [TitleBrowseController::class, 'randomContinuing'])
            ->defaults('kind', UserLibraryKind::Novel)
            ->name('.continuing.random');

        Route::get('/adapted', [MangaController::class, 'adapted'])
            ->defaults('kind', UserLibraryKind::Novel)
            ->name('.adapted');

        Route::get('/adapted/random', [TitleBrowseController::class, 'randomAdapted'])
            ->defaults('kind', UserLibraryKind::Novel)
            ->name('.adapted.random');

        Route::get('/seasons', [MangaController::class, 'browseSeason'])
            ->defaults('kind', UserLibraryKind::Novel)
            ->name('.seasons');

        Route::get('/museum', [MuseumController::class, 'index'])
            ->defaults('kind', UserLibraryKind::Novel)
            ->name('.museum');

        Route::get('/museum/{year}', [MuseumController::class, 'year'])
            ->defaults('kind', UserLibraryKind::Novel)
            ->whereNumber('year')
            ->name('.museum.year');
    });
