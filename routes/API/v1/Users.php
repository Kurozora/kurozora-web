<?php

use App\Http\Controllers\API\v1\AccessTokenController;
use App\Http\Controllers\API\v1\AchievementController;
use App\Http\Controllers\API\v1\FollowingController;
use App\Http\Controllers\API\v1\LibraryCardController;
use App\Http\Controllers\API\v1\LibraryController;
use App\Http\Controllers\API\v1\PasskeyController;
use App\Http\Controllers\API\v1\RegistrationController;
use App\Http\Controllers\API\v1\TwoFactorChallengeController;
use App\Http\Controllers\API\v1\UserBlockController;
use App\Http\Controllers\API\v1\UserMuteController;
use App\Http\Controllers\API\v1\UserController;
use App\Http\Controllers\API\v1\UserFavoriteController;
use App\Http\Controllers\API\v1\UserListRandomController;
use App\Http\Controllers\API\v1\UserNoteController;
use App\Http\Controllers\API\v1\UserTimeoutController;
use App\Http\Controllers\API\v1\UserWatchedEpisodeController;
use App\Http\Controllers\Auth\SignInWithAppleController;

Route::prefix('/users')
    ->name('.users')
    ->group(function () {
        Route::get('/', [UserController::class, 'index'])
            ->middleware('auth.kurozora:optional')
            ->name('.index');

        Route::post('/', [RegistrationController::class, 'signUp'])
            ->name('.sign-up');

        Route::post('/signin', [AccessTokenController::class, 'create'])
            ->name('.sign-in');

        Route::post('/two-factor-challenge', [TwoFactorChallengeController::class, 'create'])
            ->name('.two-factor-challenge');

        Route::post('/reset-password', [UserController::class, 'resetPassword'])
            ->name('.reset-password');

        Route::prefix('/passkeys')
            ->middleware('throttle:passkeys')
            ->name('.passkeys')
            ->group(function () {
                Route::get('/signin/options', [PasskeyController::class, 'signInOptions'])
                    ->name('.sign-in.options');

                Route::post('/signin', [PasskeyController::class, 'signIn'])
                    ->name('.sign-in');

                Route::post('/signup/options', [PasskeyController::class, 'signUpOptions'])
                    ->name('.sign-up.options');

                Route::post('/signup', [PasskeyController::class, 'signUp'])
                    ->name('.sign-up');
            });

        Route::prefix('/siwa')
            ->name('.siwa')
            ->group(function () {
                Route::post('/signin', [SignInWithAppleController::class, 'signIn'])
                    ->name('.sign-in');

                Route::post('/link', [SignInWithAppleController::class, 'link'])
                    ->middleware('auth.kurozora')
                    ->name('.link');

                Route::post('/update', [SignInWithAppleController::class, 'update'])
                    ->name('.update');
            });

        Route::prefix('{user}')
            ->group(function () {
                Route::get('/achievements', [AchievementController::class, 'index'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.achievements');

                Route::post('/block', [UserBlockController::class, 'blockUser'])
                    ->middleware(['auth.kurozora', 'user.not-timed-out'])
                    ->name('.block');

                Route::post('/mute', [UserMuteController::class, 'muteUser'])
                    ->middleware('auth.kurozora')
                    ->name('.mute');

                Route::get('/timeout', [UserTimeoutController::class, 'show'])
                    ->middleware(['auth.kurozora', 'can:moderate'])
                    ->name('.timeout.show');

                Route::post('/timeout', [UserTimeoutController::class, 'store'])
                    ->middleware(['auth.kurozora', 'can:moderate'])
                    ->name('.timeout.store');

                Route::delete('/timeout', [UserTimeoutController::class, 'destroy'])
                    ->middleware(['auth.kurozora', 'can:moderate'])
                    ->name('.timeout.destroy');

                Route::get('/library', [LibraryController::class, 'index'])
                    ->middleware(['auth.kurozora:optional', 'throttle:api.library'])
                    ->name('.library');

                Route::get('/library/card', [LibraryCardController::class, 'show'])
                    ->middleware(['auth.kurozora:optional', 'throttle:api.library'])
                    ->name('.library.card');

                Route::get('/library/index', [LibraryController::class, 'libraryIndex'])
                    ->middleware(['auth.kurozora:optional', 'throttle:api.library'])
                    ->name('.library.index');

                Route::get('/library/random', [UserListRandomController::class, 'library'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.library.random');

                Route::get('/favorites', [UserFavoriteController::class, 'index'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.favorites');

                Route::get('/favorites/random', [UserListRandomController::class, 'favorite'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.favorites.random');

                Route::get('/posts', [UserController::class, 'getPosts'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.posts');

                // Used by app versions up to 1.16.0.
                Route::get('/feed-messages', [UserController::class, 'getPosts'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.feed-messages');

                Route::post('/follow', [FollowingController::class, 'followUser'])
                    ->middleware(['auth.kurozora', 'user.not-timed-out'])
                    ->can('follow', 'user')
                    ->name('.follow');

                Route::get('/followers', [FollowingController::class, 'getFollowers'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.followers');

                Route::get('/following', [FollowingController::class, 'getFollowing'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.following');

                Route::get('/reviews', [UserController::class, 'getRatings'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.reviews');

                Route::get('/notes', [UserNoteController::class, 'overlay'])
                    ->middleware('auth.kurozora')
                    ->name('.notes');

                Route::get('/watched', [UserWatchedEpisodeController::class, 'overlay'])
                    ->middleware('auth.kurozora')
                    ->name('.watched');

                Route::get('/profile', [UserController::class, 'profile'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.profile');

                Route::get('/showcase', [UserController::class, 'showcase'])
                    ->middleware('auth.kurozora:optional')
                    ->name('.showcase');

                Route::get('/in-common', [UserController::class, 'inCommon'])
                    ->middleware('auth.kurozora')
                    ->name('.in-common');
            });

        Route::get('/search/{user:slug}', [UserController::class, 'search'])
            ->middleware('auth.kurozora:optional')
            ->name('.search');

        Route::delete('/delete', [UserController::class, 'delete'])
            ->middleware('auth.kurozora')
            ->name('delete');
    });
