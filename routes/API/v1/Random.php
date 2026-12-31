<?php

use App\Enums\UserLibraryKind;
use App\Http\Controllers\API\v1\TitleBrowseController;

Route::prefix('/random')
    ->name('.random')
    ->middleware(['auth.kurozora:optional', 'cache.headers:private;no_cache;etag'])
    ->group(function () {
        Route::get('/anime', [TitleBrowseController::class, 'random'])
            ->defaults('kind', UserLibraryKind::Anime)
            ->name('.anime');

        Route::get('/manga', [TitleBrowseController::class, 'random'])
            ->defaults('kind', UserLibraryKind::Manga)
            ->name('.manga');

        Route::get('/novels', [TitleBrowseController::class, 'random'])
            ->defaults('kind', UserLibraryKind::Novel)
            ->name('.novels');

        Route::get('/games', [TitleBrowseController::class, 'random'])
            ->defaults('kind', UserLibraryKind::Game)
            ->name('.games');

        Route::get('/live-action', [TitleBrowseController::class, 'random'])
            ->defaults('kind', UserLibraryKind::LiveAction)
            ->name('.live-action');
    });
