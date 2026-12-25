<?php

use App\Http\Controllers\API\v1\APIController;
use App\Http\Controllers\Web\MiscController;

Route::get('/', [APIController::class, 'index'])
    ->name('api.index');

Route::prefix('/v1')
    ->name('api')
    ->group(function () {
        Route::get('/', [MiscController::class, 'apiIndex']);

        Route::get('/info', [APIController::class, 'info'])
            ->middleware('cache.headers:private;max_age=3600;etag')
            ->name('.info');

        Route::get('/settings', [APIController::class, 'settings'])
            ->middleware('cache.headers:private;max_age=3600;etag')
            ->name('.settings');

        Route::get('/test', [APIController::class, 'test'])
            ->name('.test');

        require 'API/v1/Anime.php';
        require 'API/v1/Broadcasting.php';
        require 'API/v1/Cast.php';
        require 'API/v1/Chapters.php';
        require 'API/v1/Characters.php';
        require 'API/v1/Charts.php';
        require 'API/v1/Comments.php';
        require 'API/v1/Contributions.php';
        require 'API/v1/Discord.php';
        require 'API/v1/Episodes.php';
        require 'API/v1/Explore.php';
        require 'API/v1/FaceDetections.php';
        require 'API/v1/Franchises.php';
        require 'API/v1/Games.php';
        require 'API/v1/Genres.php';
        require 'API/v1/Gifs.php';
        require 'API/v1/Images.php';
        require 'API/v1/Feed.php';
        require 'API/v1/Languages.php';
        require 'API/v1/Leaderboards.php';
        require 'API/v1/Legal.php';
        require 'API/v1/LiveAction.php';
        require 'API/v1/Manga.php';
        require 'API/v1/Me.php';
        require 'API/v1/MyAnimeList.php';
        require 'API/v1/Novels.php';
        require 'API/v1/OAuth.php';
        require 'API/v1/ParentalGuide.php';
        require 'API/v1/People.php';
        require 'API/v1/Platforms.php';
        require 'API/v1/Players.php';
        require 'API/v1/ProfileDecorations.php';
        require 'API/v1/Providers.php';
        require 'API/v1/Random.php';
        require 'API/v1/Reviews.php';
        require 'API/v1/Rooms.php';
        require 'API/v1/Schedule.php';
        require 'API/v1/Search.php';
        require 'API/v1/Seasons.php';
        require 'API/v1/Songs.php';
        require 'API/v1/Staff.php';
        require 'API/v1/Stats.php';
        require 'API/v1/Stickers.php';
        require 'API/v1/Studios.php';
        require 'API/v1/Store.php';
        require 'API/v1/Tags.php';
        require 'API/v1/Themes.php';
        require 'API/v1/Theme Store.php';
        require 'API/v1/Tools.php';
        require 'API/v1/Users.php';
        require 'API/v1/Volumes.php';
        require 'API/v1/Minigames/Kotodama.php';
    });

Route::fallback([APIController::class, 'error'])
    ->name('.fallback');
