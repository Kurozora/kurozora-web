<?php

use App\Http\Controllers\API\v1\DiscordMemberController;
use App\Http\Controllers\API\v1\EpisodeController;
use App\Http\Controllers\API\v1\LibraryController;
use App\Http\Controllers\API\v1\MeController;
use App\Http\Middleware\ActAsDiscordMember;
use App\Http\Middleware\AuthenticateDiscordBot;

Route::prefix('/discord/members')
    ->middleware(AuthenticateDiscordBot::class)
    ->name('.discord.members')
    ->group(function () {
        Route::get('/', [DiscordMemberController::class, 'index'])
            ->name('.index');

        Route::prefix('{discordUserID}')
            ->middleware(ActAsDiscordMember::class)
            ->group(function () {
                Route::get('/library', [MeController::class, 'getLibrary'])
                    ->name('.library.index');

                Route::post('/library', [LibraryController::class, 'create'])
                    ->name('.library.create');

                Route::get('/up-next', [DiscordMemberController::class, 'upNext'])
                    ->name('.up-next');

                Route::post('/episodes/{episode}/watched', [EpisodeController::class, 'watched'])
                    ->name('.episodes.watched');
            });
    });
