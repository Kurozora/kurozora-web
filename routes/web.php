<?php

use App\Http\Controllers\API\v1\MiscController;
use App\Http\Controllers\Web\Auth\ImpersonateController;
use App\Http\Controllers\Web\GifProxyController;
use App\Http\Controllers\Web\HomeController;
use App\Http\Controllers\Web\LinkPreviewController;
use App\Http\Controllers\Web\MapKitController;
use App\Http\Controllers\Web\MusicKitController;
use App\Http\Controllers\Web\ScheduleController;
use App\Http\Controllers\Web\SectionController;
use App\Http\Controllers\Web\WelcomeController;

Route::get('chat', function () {
    return view('chat');
})
    ->name('chat');

Route::get('/', [HomeController::class, 'index'])
    ->name('home');

Route::get('welcome', [WelcomeController::class, 'index'])
    ->name('welcome');

Route::delete('impersonation', [ImpersonateController::class, 'stopImpersonating'])
    ->name('impersonation.stop');

Route::prefix('.well-known')
    ->name('.well-known')
    ->group(function () {
        Route::get('apple-app-site-association', [MiscController::class, 'appleAppSiteAssociation'])
            ->name('.apple-app-site-association');

        Route::get('change-password', function () {
            return redirect()->route('profile.settings.account');
        })
            ->name('.change-password');
    });

Route::get('schedule', [ScheduleController::class, 'index'])
    ->name('schedule');

Route::get('schedule/section', [SectionController::class, 'schedule'])
    ->middleware('auth')
    ->name('schedule.section');

Route::get('/settings', function () {
    return to_route('profile.settings');
})
    ->name('settings');

Route::get('/link-preview', [LinkPreviewController::class, 'show'])
    ->middleware('auth')
    ->name('link-preview');

Route::get('/gif-proxy', [GifProxyController::class, 'show'])
    ->middleware('throttle:gif-proxy')
    ->name('gif-proxy');

Route::get('/musickit/token', [MusicKitController::class, 'token'])
    ->middleware(['throttle:60,1', 'cache.headers:private;max_age=10800;etag'])
    ->name('musickit.token');

Route::get('/mapkit/token', [MapKitController::class, 'token'])
    ->middleware(['auth', 'throttle:30,1', 'cache.headers:private;max_age=300;etag'])
    ->name('mapkit.token');

// Authentication routes
require 'Web/Authentication.php';

// Landing pages
require 'Web/Anime.php';
require 'Web/AniDB.php';
require 'Web/AppleRootCerts.php';
require 'Web/AniList.php';
require 'Web/AnimePlanet.php';
require 'Web/AniSearch.php';
require 'Web/App Icon.php';
require 'Web/Cards.php';
require 'Web/Charts.php';
require 'Web/Characters.php';
require 'Web/Comments.php';
require 'Web/Compare.php';
require 'Web/Contributions.php';
require 'Web/Digest.php';
require 'Web/Embed.php';
require 'Web/Episodes.php';
require 'Web/Explore.php';
require 'Web/Feed.php';
require 'Web/Franchises.php';
require 'Web/Games.php';
require 'Web/Genres.php';
require 'Web/IMDB.php';
require 'Web/Journal.php';
require 'Web/Kitsu.php';
require 'Web/Kurozora+.php';
require 'Web/Leaderboards.php';
require 'Web/Library.php';
require 'Web/LiveAction.php';
require 'Web/LiveChart.php';
require 'Web/Manga.php';
require 'Web/Me.php';
require 'Web/Museum.php';
require 'Web/MyAnimeList.php';
require 'Web/Notifications.php';
require 'Web/Notify.php';
require 'Web/Novels.php';
require 'Web/People.php';
require 'Web/Platforms.php';
require 'Web/Players.php';
require 'Web/Presence.php';
require 'Web/Profile.php';
require 'Web/Providers.php';
require 'Web/Recap.php';
require 'Web/Rooms.php';
require 'Web/Syoboi.php';
require 'Web/Search.php';
require 'Web/Seasons.php';
require 'Web/Songs.php';
require 'Web/Staff.php';
require 'Web/Stats.php';
require 'Web/Stickers.php';
require 'Web/Studios.php';
require 'Web/Tags.php';
require 'Web/Theme.php';
require 'Web/Theme Store.php';
require 'Web/Tip Jar.php';
require 'Web/Trakt.php';
require 'Web/TVDB.php';
require 'Web/UpNext.php';
require 'Web/Volumes.php';
require 'Web/Chapters.php';
require 'Web/Minigames/Kotodama.php';

// Knowledge Base
require 'Web/Knowledge Base.php';

// Misc pages
require 'Web/Misc.php';

// Legal pages
require 'Web/Legal.php';
