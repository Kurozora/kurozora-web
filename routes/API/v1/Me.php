<?php

use App\Http\Controllers\API\v1\MeContributionController;
use App\Http\Controllers\API\v1\MeController;
use App\Http\Controllers\API\v1\MeEmailVerificationNotificationController;
use App\Http\Controllers\API\v1\MePasswordController;
use App\Http\Controllers\API\v1\MeTimeoutAppealController;
use App\Http\Controllers\API\v1\UserAppThemeController;
use App\Http\Controllers\API\v1\UserMuteController;

Route::prefix('/me')
    ->name('.me')
    ->group(function () {
        Route::get('/', [MeController::class, 'me'])
            ->middleware('auth.kurozora');

        Route::post('/', [MeController::class, 'updateProfile'])
            ->middleware(['auth.kurozora', 'user.not-timed-out'])
            ->name('.update');

        Route::post('/email/verification-notification', [MeEmailVerificationNotificationController::class, 'store'])
            ->middleware(['auth.kurozora', 'throttle:api.email.verification'])
            ->name('.email.verification-notification');

        Route::get('/contributions', [MeContributionController::class, 'index'])
            ->middleware('auth.kurozora')
            ->name('.contributions');

        Route::get('/contributions/progress', [MeContributionController::class, 'progress'])
            ->middleware('auth.kurozora')
            ->name('.contributions.progress');

        Route::post('/contributions/{contributionChange}/withdraw', [MeContributionController::class, 'withdraw'])
            ->middleware('auth.kurozora')
            ->name('.contributions.withdraw');

        Route::get('/blocked', [MeController::class, 'getBlocked'])
            ->middleware('auth.kurozora')
            ->name('.blocked');

        Route::get('/muted/users', [UserMuteController::class, 'users'])
            ->middleware('auth.kurozora')
            ->name('.muted.users');

        Route::get('/muted/conversations', [UserMuteController::class, 'conversations'])
            ->middleware('auth.kurozora')
            ->name('.muted.conversations');

        Route::get('/muted/words', [UserMuteController::class, 'words'])
            ->middleware('auth.kurozora')
            ->name('.muted.words');

        Route::post('/muted/words', [UserMuteController::class, 'muteWord'])
            ->middleware('auth.kurozora')
            ->name('.muted.words.store');

        Route::post('/muted/words/delete', [UserMuteController::class, 'unmuteWord'])
            ->middleware('auth.kurozora')
            ->name('.muted.words.delete');

        Route::get('/followers', [MeController::class, 'getFollowers'])
            ->middleware('auth.kurozora')
            ->name('.followers');

        Route::get('/following', [MeController::class, 'getFollowing'])
            ->middleware('auth.kurozora')
            ->name('.following');

        Route::post('/password', [MePasswordController::class, 'update'])
            ->middleware('auth.kurozora')
            ->name('.password.update');

        Route::get('/reviews', [MeController::class, 'getRatings'])
            ->middleware('auth.kurozora')
            ->name('.reviews');

        Route::get('/themes', [UserAppThemeController::class, 'index'])
            ->middleware(['auth.kurozora', 'user.is-pro-or-subscribed'])
            ->name('.themes');

        Route::post('/themes', [UserAppThemeController::class, 'store'])
            ->middleware(['auth.kurozora', 'user.is-pro-or-subscribed'])
            ->name('.themes.store');

        Route::put('/themes/{userAppTheme}', [UserAppThemeController::class, 'update'])
            ->middleware(['auth.kurozora', 'user.is-pro-or-subscribed'])
            ->name('.themes.update');

        Route::delete('/themes/{userAppTheme}', [UserAppThemeController::class, 'destroy'])
            ->middleware(['auth.kurozora', 'user.is-pro-or-subscribed'])
            ->name('.themes.destroy');

        Route::post('/timeout/appeal', [MeTimeoutAppealController::class, 'store'])
            ->middleware('auth.kurozora')
            ->name('.timeout.appeal');

        Route::post('/timeout/appeal/update', [MeTimeoutAppealController::class, 'update'])
            ->middleware('auth.kurozora')
            ->name('.timeout.appeal.update');

        require 'Me/Access-Tokens.php';
        require 'Me/Achievements.php';
        require 'Me/Chapters.php';
        require 'Me/Digest.php';
        require 'Me/Discord.php';
        require 'Me/Episodes.php';
        require 'Me/Family.php';
        require 'Me/Favorites.php';
        require 'Me/Feed-Messages.php'; // Used by app versions up to 1.16.0.
        require 'Me/Library.php';
        require 'Me/Notes.php';
        require 'Me/Notifications.php';
        require 'Me/Passkeys.php';
        require 'Me/Patreon.php';
        require 'Me/Posts.php';
        require 'Me/Recap.php';
        require 'Me/Reminders.php';
        require 'Me/Scrobble.php';
        require 'Me/Sessions.php';
        require 'Me/Settings.php';
        require 'Me/Two-Factor.php';
    });
