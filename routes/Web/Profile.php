<?php

use App\Enums\UserLibraryKind;
use App\Http\Controllers\Web\AppIconController;
use App\Http\Controllers\Web\Auth\AccountSwitcherController;
use App\Http\Controllers\Web\KurozoraPlusController;
use App\Http\Controllers\Web\LegalController;
use App\Http\Controllers\Web\MeController;
use App\Http\Controllers\Web\Profile\AchievementController;
use App\Http\Controllers\Web\Profile\BlockedController;
use App\Http\Controllers\Web\Profile\MutedController;
use App\Http\Controllers\Web\Profile\FavoriteController;
use App\Http\Controllers\Web\Profile\FollowerController;
use App\Http\Controllers\Web\Profile\FollowingController;
use App\Http\Controllers\Web\Profile\InCommonController;
use App\Http\Controllers\Web\Profile\LibraryController;
use App\Http\Controllers\Web\Profile\PushSubscriptionController;
use App\Http\Controllers\Web\Profile\RatingController;
use App\Http\Controllers\Web\Profile\ReminderController;
use App\Http\Controllers\Web\Profile\SessionController;
use App\Http\Controllers\Web\Profile\SettingsController;
use App\Http\Controllers\Web\SectionController;
use App\Http\Controllers\Web\StickerController;
use App\Http\Controllers\Web\ThemeStoreController;
use App\Http\Controllers\Web\TipJarController;
use App\Http\Controllers\Web\UserProfileController;

Route::prefix('/profile')
    ->name('profile')
    ->group(function () {
        Route::get('/', [MeController::class, 'index'])
            ->middleware(['auth'])
            ->name('.index');

        Route::prefix('/settings')
            ->group(function () {
                Route::get('/', [SettingsController::class, 'index'])
                    ->name('.settings');

                Route::get('/switch-account', [AccountSwitcherController::class, 'settings'])
                    ->name('.settings.switch-account');

                Route::get('/display', [SettingsController::class, 'display'])
                    ->name('.settings.display');

                Route::get('/display/schedule', [SettingsController::class, 'displaySchedule'])
                    ->name('.settings.display.schedule');

                Route::get('/icon', [AppIconController::class, 'settings'])
                    ->name('.settings.icon');

                Route::get('/library', [SettingsController::class, 'library'])
                    ->name('.settings.library');

                Route::get('/motion', [SettingsController::class, 'motion'])
                    ->name('.settings.motion');

                Route::get('/music', [SettingsController::class, 'music'])
                    ->name('.settings.music');

                Route::get('/theme', [ThemeStoreController::class, 'settings'])
                    ->name('.settings.theme');

                Route::get('/notifications', [SettingsController::class, 'notifications'])
                    ->name('.settings.notifications');

                Route::get('/reminders', [SettingsController::class, 'reminders'])
                    ->name('.settings.reminders');

                Route::get('/stickers', [StickerController::class, 'settings'])
                    ->name('.settings.stickers');

                Route::get('/privacy', [SettingsController::class, 'privacy'])
                    ->name('.settings.privacy');

                Route::get('/privacy/policy', [LegalController::class, 'privacyPolicySettings'])
                    ->name('.settings.privacy.policy');

                Route::get('/unlock-features', [KurozoraPlusController::class, 'settings'])
                    ->name('.settings.unlock-features');

                Route::get('/tip-jar', [TipJarController::class, 'settings'])
                    ->name('.settings.tip-jar');

                Route::middleware('auth')
                    ->group(function () {
                        Route::get('/account', [SettingsController::class, 'account'])
                            ->name('.settings.account');

                        Route::get('/account/personal-information', [SettingsController::class, 'accountPersonalInformation'])
                            ->name('.settings.account.personal-information');

                        Route::get('/account/rating-style', [SettingsController::class, 'accountRatingStyle'])
                            ->name('.settings.account.rating-style');

                        Route::get('/account/password', [SettingsController::class, 'accountPassword'])
                            ->name('.settings.account.password');

                        Route::get('/account/passkeys', [SettingsController::class, 'accountPasskeys'])
                            ->name('.settings.account.passkeys');

                        Route::get('/account/two-factor-authentication', [SettingsController::class, 'accountTwoFactorAuthentication'])
                            ->name('.settings.account.two-factor-authentication');

                        Route::get('/account/sign-in-with-apple', [SettingsController::class, 'accountSignInWithApple'])
                            ->name('.settings.account.sign-in-with-apple');

                        Route::get('/account/patreon', [SettingsController::class, 'accountPatreon'])
                            ->name('.settings.account.patreon');

                        Route::get('/account/discord', [SettingsController::class, 'accountDiscord'])
                            ->name('.settings.account.discord');

                        Route::get('/family', [SettingsController::class, 'family'])
                            ->name('.settings.family');

                        Route::get('/sessions', [SessionController::class, 'index'])
                            ->name('.settings.sessions');

                        Route::get('/library/tracking', [SettingsController::class, 'libraryTracking'])
                            ->name('.settings.library.tracking');

                        Route::get('/library/import', [SettingsController::class, 'libraryImport'])
                            ->name('.settings.library.import');

                        Route::get('/library/delete', [SettingsController::class, 'libraryDelete'])
                            ->name('.settings.library.delete');

                        Route::get('/library/embeds/{libraryEmbed}', [SettingsController::class, 'libraryEmbed'])
                            ->name('.settings.library.embed');

                        Route::get('/reminders/subscription', [SettingsController::class, 'remindersSubscription'])
                            ->name('.settings.reminders.subscription');

                        Route::post('/reminders/push-subscription', [PushSubscriptionController::class, 'store'])
                            ->name('.settings.reminders.push-subscription.store');

                        Route::delete('/reminders/push-subscription', [PushSubscriptionController::class, 'destroy'])
                            ->name('.settings.reminders.push-subscription.destroy');

                        if (config('app.debug')) {
                            Route::post('/reminders/test-reminder', [PushSubscriptionController::class, 'test'])
                                ->name('.settings.reminders.test-reminder');
                        }

                        Route::get('/privacy/blocked', [BlockedController::class, 'settings'])
                            ->name('.settings.privacy.blocked');

                        Route::get('/privacy/muted/users', [MutedController::class, 'users'])
                            ->name('.settings.privacy.muted.users');

                        Route::get('/privacy/muted/words', [MutedController::class, 'words'])
                            ->name('.settings.privacy.muted.words');

                        Route::get('/privacy/muted/conversations', [MutedController::class, 'conversations'])
                            ->name('.settings.privacy.muted.conversations');

                        Route::get('/contributions', [SettingsController::class, 'contributions'])
                            ->name('.settings.contributions');

                        Route::get('/contributions/yours', [SettingsController::class, 'yourContributions'])
                            ->name('.settings.contributions.yours');

                        Route::get('/{user}', [SettingsController::class, 'user'])
                            ->name('.settings.user');

                        Route::get('/{user}/rating-style', [SettingsController::class, 'userRatingStyle'])
                            ->name('.settings.user.rating-style');
                    });
            });

        Route::prefix('/{user}')
            ->middleware('can:view,user')
            ->group(function () {
                Route::get('/', [UserProfileController::class, 'show'])
                    ->name('.details');

                Route::get('/sections/{section}', [SectionController::class, 'profile'])
                    ->where('section', 'banner-image|profile-image')
                    ->middleware('auth')
                    ->name('.section');

                Route::prefix('/anime')
                    ->name('.anime')
                    ->group(function () {
                        Route::get('/', [LibraryController::class, 'show'])
                            ->defaults('kind', UserLibraryKind::Anime)
                            ->name('.library');

                        Route::get('/random', [LibraryController::class, 'random'])
                            ->defaults('kind', UserLibraryKind::Anime)
                            ->name('.library.random');

                        Route::get('/titles', [LibraryController::class, 'titles'])
                            ->defaults('kind', UserLibraryKind::Anime)
                            ->middleware('throttle:api.library')
                            ->name('.library.titles');

                        Route::get('/favorites', [FavoriteController::class, 'index'])
                            ->defaults('kind', UserLibraryKind::Anime)
                            ->name('.favorites');

                        Route::get('/favorites/random', [FavoriteController::class, 'random'])
                            ->defaults('kind', UserLibraryKind::Anime)
                            ->name('.favorites.random');

                        Route::get('/reminders', [ReminderController::class, 'index'])
                            ->defaults('kind', UserLibraryKind::Anime)
                            ->name('.reminders');

                        Route::get('/reminders/random', [ReminderController::class, 'random'])
                            ->defaults('kind', UserLibraryKind::Anime)
                            ->name('.reminders.random');
                    });

                Route::prefix('/games')
                    ->name('.games')
                    ->group(function () {
                        Route::get('/', [LibraryController::class, 'show'])
                            ->defaults('kind', UserLibraryKind::Game)
                            ->name('.library');

                        Route::get('/random', [LibraryController::class, 'random'])
                            ->defaults('kind', UserLibraryKind::Game)
                            ->name('.library.random');

                        Route::get('/titles', [LibraryController::class, 'titles'])
                            ->defaults('kind', UserLibraryKind::Game)
                            ->middleware('throttle:api.library')
                            ->name('.library.titles');

                        Route::get('/favorites', [FavoriteController::class, 'index'])
                            ->defaults('kind', UserLibraryKind::Game)
                            ->name('.favorites');

                        Route::get('/favorites/random', [FavoriteController::class, 'random'])
                            ->defaults('kind', UserLibraryKind::Game)
                            ->name('.favorites.random');

//                        Route::get('/reminders', Reminders::class)
//                            ->defaults('kind', UserLibraryKind::Game)
//                            ->name('.reminders');
                    });

                Route::prefix('/live-action')
                    ->name('.live-action')
                    ->group(function () {
                        Route::get('/', [LibraryController::class, 'show'])
                            ->defaults('kind', UserLibraryKind::LiveAction)
                            ->name('.library');

                        Route::get('/random', [LibraryController::class, 'random'])
                            ->defaults('kind', UserLibraryKind::LiveAction)
                            ->name('.library.random');

                        Route::get('/titles', [LibraryController::class, 'titles'])
                            ->defaults('kind', UserLibraryKind::LiveAction)
                            ->middleware('throttle:api.library')
                            ->name('.library.titles');

                        Route::get('/favorites', [FavoriteController::class, 'index'])
                            ->defaults('kind', UserLibraryKind::LiveAction)
                            ->name('.favorites');

                        Route::get('/favorites/random', [FavoriteController::class, 'random'])
                            ->defaults('kind', UserLibraryKind::LiveAction)
                            ->name('.favorites.random');

                        Route::get('/reminders', [ReminderController::class, 'index'])
                            ->defaults('kind', UserLibraryKind::LiveAction)
                            ->name('.reminders');

                        Route::get('/reminders/random', [ReminderController::class, 'random'])
                            ->defaults('kind', UserLibraryKind::LiveAction)
                            ->name('.reminders.random');
                    });

                Route::prefix('/manga')
                    ->name('.manga')
                    ->group(function () {
                        Route::get('/', [LibraryController::class, 'show'])
                            ->defaults('kind', UserLibraryKind::Manga)
                            ->name('.library');

                        Route::get('/random', [LibraryController::class, 'random'])
                            ->defaults('kind', UserLibraryKind::Manga)
                            ->name('.library.random');

                        Route::get('/titles', [LibraryController::class, 'titles'])
                            ->defaults('kind', UserLibraryKind::Manga)
                            ->middleware('throttle:api.library')
                            ->name('.library.titles');

                        Route::get('/favorites', [FavoriteController::class, 'index'])
                            ->defaults('kind', UserLibraryKind::Manga)
                            ->name('.favorites');

                        Route::get('/favorites/random', [FavoriteController::class, 'random'])
                            ->defaults('kind', UserLibraryKind::Manga)
                            ->name('.favorites.random');

//                        Route::get('/reminders', Reminders::class)
//                            ->defaults('kind', UserLibraryKind::Manga)
//                            ->name('.reminders');
                    });

                Route::prefix('/novels')
                    ->name('.novels')
                    ->group(function () {
                        Route::get('/', [LibraryController::class, 'show'])
                            ->defaults('kind', UserLibraryKind::Novel)
                            ->name('.library');

                        Route::get('/random', [LibraryController::class, 'random'])
                            ->defaults('kind', UserLibraryKind::Novel)
                            ->name('.library.random');

                        Route::get('/titles', [LibraryController::class, 'titles'])
                            ->defaults('kind', UserLibraryKind::Novel)
                            ->middleware('throttle:api.library')
                            ->name('.library.titles');

                        Route::get('/favorites', [FavoriteController::class, 'index'])
                            ->defaults('kind', UserLibraryKind::Novel)
                            ->name('.favorites');

                        Route::get('/favorites/random', [FavoriteController::class, 'random'])
                            ->defaults('kind', UserLibraryKind::Novel)
                            ->name('.favorites.random');
                    });

                Route::get('/achievements',[AchievementController::class, 'index'])
                    ->name('.achievements');

                Route::get('/followers', [FollowerController::class, 'index'])
                    ->name('.followers');

                Route::get('/following', [FollowingController::class, 'index'])
                    ->name('.following');

                Route::get('/in-common', [InCommonController::class, 'index'])
                    ->middleware('auth')
                    ->name('.in-common');

                Route::get('/in-common/{section}', [InCommonController::class, 'show'])
                    ->where('section', 'loved|disagreements|discoveries|titles')
                    ->middleware('auth')
                    ->name('.in-common.section');

                Route::get('/in-common/{section}/random', [InCommonController::class, 'random'])
                    ->where('section', 'loved|disagreements|discoveries|titles')
                    ->middleware('auth')
                    ->name('.in-common.random');

                Route::get('/ratings', [RatingController::class, 'index'])
                    ->name('.ratings');

                Route::get('/blocked', [BlockedController::class, 'index'])
                    ->middleware('auth')
                    ->name('.blocked');
            });
    });

 Route::get('/animelist/{user?}', [LibraryController::class, 'index'])
    ->defaults('kind', UserLibraryKind::Anime)
    ->name('animelist');

 Route::get('/mangalist/{user?}', [LibraryController::class, 'index'])
    ->defaults('kind', UserLibraryKind::Manga)
    ->name('mangalist');

 Route::get('/novellist/{user?}', [LibraryController::class, 'index'])
    ->defaults('kind', UserLibraryKind::Novel)
    ->name('novellist');

 Route::get('/gamelist/{user?}', [LibraryController::class, 'index'])
    ->defaults('kind', UserLibraryKind::Game)
    ->name('gamelist');

 Route::get('/liveactionlist/{user?}', [LibraryController::class, 'index'])
    ->defaults('kind', UserLibraryKind::LiveAction)
    ->name('liveactionlist');
