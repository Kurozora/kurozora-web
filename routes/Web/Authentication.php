<?php

use App\Http\Controllers\Web\Auth\AccountSwitcherController;
use App\Http\Controllers\Web\Auth\AuthorizationController;
use App\Http\Controllers\Web\Auth\PasskeyController;
use App\Http\Controllers\Web\Auth\SignInWithAppleController;
use App\Http\Controllers\Web\AuthenticatedSessionController;
use App\Http\Controllers\Web\ConfirmedTwoFactorAuthenticationController;
use App\Http\Controllers\Web\DiscordController;
use App\Http\Controllers\Web\EmailChangeController;
use App\Http\Controllers\Web\EmailVerificationNotificationController;
use App\Http\Controllers\Web\EmailVerificationPromptController;
use App\Http\Controllers\Web\Invitation\FamilyInviteController;
use App\Http\Controllers\Web\MergeLibraryController;
use App\Http\Controllers\Web\NewPasswordController;
use App\Http\Controllers\Web\PasswordResetLinkController;
use App\Http\Controllers\Web\PatreonController;
use App\Http\Controllers\Web\RecoveryCodeController;
use App\Http\Controllers\Web\SignUpUserChildController;
use App\Http\Controllers\Web\SignUpUserController;
use App\Http\Controllers\Web\TwoFactorAuthenticatedSessionController;
use App\Http\Controllers\Web\TwoFactorAuthenticationController;
use App\Http\Controllers\Web\TwoFactorQrCodeController;
use App\Http\Controllers\Web\TwoFactorSecretKeyController;
use App\Http\Controllers\Web\VerifyEmailController;
use Illuminate\Support\Facades\Route;

// Merge library
Route::get('/merge-library', [MergeLibraryController::class, 'index'])
    ->middleware(['auth'])
    ->name('merge-library');

// Sign In
Route::get('/sign-in', [AuthenticatedSessionController::class, 'create'])
    ->middleware(['guest'])
    ->name('sign-in');

Route::post('/sign-in', [AuthenticatedSessionController::class, 'store'])
    ->middleware(['guest', 'throttle:6,1']);

// Sign Out
Route::post('/sign-out', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware(['auth'])
    ->name('sign-out');

// Account Switcher
Route::prefix('/accounts')
    ->name('accounts')
    ->group(function () {
        Route::get('/add', [AccountSwitcherController::class, 'create'])
            ->name('.create');

        Route::post('/{user}/switch', [AccountSwitcherController::class, 'update'])
            ->name('.switch');

        Route::delete('/{user}', [AccountSwitcherController::class, 'destroy'])
            ->name('.destroy');
    });

// OAuth
Route::prefix('/oauth/authorize')
    ->name('oauth.authorize')
    ->group(function () {
        Route::get('/', [AuthorizationController::class, 'create']);

        Route::get('/{status}', [AuthorizationController::class, 'show'])
            ->whereIn('status', ['finish', 'done', 'failed'])
            ->name('.status');
    });

// Sign Up
Route::prefix('/sign-up')
    ->group(function () {
        Route::get('/', [SignUpUserController::class, 'create'])
            ->middleware(['guest'])
            ->name('sign-up');

        Route::post('/', [SignUpUserController::class, 'store'])
            ->middleware(['guest', 'throttle:6,1']);

        Route::get('/child', [SignUpUserChildController::class, 'create'])
            ->middleware(['auth'])
            ->can('create_child', App\Models\User::class)
            ->name('sign-up.child');

        Route::post('/child', [SignUpUserChildController::class, 'store'])
            ->can('create_child', App\Models\User::class)
            ->middleware(['auth']);
    });

Route::prefix('/passkeys')
    ->name('passkeys')
    ->group(function () {
        Route::get('/sign-in/options', [PasskeyController::class, 'signInOptions'])
            ->middleware(['guest', 'throttle:passkeys'])
            ->name('.sign-in.options');

        Route::post('/sign-in', [PasskeyController::class, 'signIn'])
            ->middleware(['guest', 'throttle:passkeys'])
            ->name('.sign-in');

        Route::post('/sign-up/account', [PasskeyController::class, 'prepareSignUp'])
            ->middleware(['guest', 'throttle:passkeys'])
            ->name('.sign-up.account');

        Route::get('/sign-up/options', [PasskeyController::class, 'signUpOptions'])
            ->middleware(['guest', 'throttle:passkeys'])
            ->name('.sign-up.options');

        Route::post('/sign-up', [PasskeyController::class, 'signUp'])
            ->middleware(['guest', 'throttle:passkeys'])
            ->name('.sign-up');

        Route::get('/confirm/options', [PasskeyController::class, 'confirmOptions'])
            ->middleware(['auth', 'throttle:passkeys'])
            ->name('.confirm.options');

        Route::post('/confirm', [PasskeyController::class, 'confirm'])
            ->middleware(['auth', 'throttle:passkeys'])
            ->name('.confirm');

        Route::get('/options', [PasskeyController::class, 'registrationOptions'])
            ->middleware(['auth', 'password.confirm', 'throttle:passkeys'])
            ->name('.options');

        Route::post('/', [PasskeyController::class, 'store'])
            ->middleware(['auth', 'password.confirm', 'throttle:passkeys'])
            ->name('.store');
    });

Route::prefix('/siwa')
    ->name('siwa')
    ->group(function () {
        Route::post('/sign-in', [SignInWithAppleController::class, 'signIn'])
            ->middleware(['guest'])
            ->name('.sign-in');

        Route::get('/confirm', [SignInWithAppleController::class, 'confirm'])
            ->middleware(['auth'])
            ->name('.confirm');

        Route::get('/link', [SignInWithAppleController::class, 'link'])
            ->middleware(['auth', 'password.confirm'])
            ->name('.link');

        Route::get('/link/email', [SignInWithAppleController::class, 'chooseEmail'])
            ->middleware(['auth'])
            ->name('.link.email');

        Route::post('/link', [SignInWithAppleController::class, 'storeLink'])
            ->middleware(['auth'])
            ->name('.link.store');

        Route::post('/callback', [SignInWithAppleController::class, 'callback'])
            ->name('.callback');
    });

Route::prefix('/discord')
    ->name('discord')
    ->group(function () {
        Route::get('/connect', [DiscordController::class, 'connect'])
            ->middleware(['auth', 'password.confirm'])
            ->name('.connect');

        Route::get('/callback', [DiscordController::class, 'callback'])
            ->name('.callback');
    });

Route::prefix('/patreon')
    ->name('patreon')
    ->group(function () {
        Route::get('/connect', [PatreonController::class, 'connect'])
            ->middleware(['auth', 'password.confirm'])
            ->name('.connect');

        Route::get('/callback', [PatreonController::class, 'callback'])
            ->name('.callback');
    });

// Email Change
Route::get('/email/change/{id}/{address}/{hash}', [EmailChangeController::class, 'confirm'])
    ->middleware(['signed'])
    ->where('address', 'current|new')
    ->name('email.change.confirm');

// Family
Route::name('family')
    ->prefix('/family')
    ->group(function () {
        Route::get('/invite/{id}/{hash}', [FamilyInviteController::class, 'show'])
            ->middleware(['auth', 'signed'])
            ->name('.invite');

        Route::post('/invite/{id}/{hash}', [FamilyInviteController::class, 'store'])
            ->middleware(['auth', 'signed', 'throttle:6,1'])
            ->name('.invite.store');
    });

// Email Verification
Route::name('verification')
    ->group(function () {
        Route::get('/email/verify', [EmailVerificationPromptController::class, '__invoke'])
            ->middleware(['auth'])
            ->name('.notice');

        Route::get('/email/verify/{id}/{hash}', [VerifyEmailController::class, '__invoke'])
            ->middleware(['auth', 'signed', 'throttle:6,1'])
            ->name('.verify');

        Route::post('/email/verification-notification', [EmailVerificationNotificationController::class, 'store'])
            ->middleware(['auth', 'throttle:6,1'])
            ->name('.send');
    });

// Password Reset
Route::name('password')
    ->group(function () {
        Route::get('/forgot-password', [PasswordResetLinkController::class, 'create'])
            ->middleware(['guest'])
            ->name('.request');

        Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])
            ->middleware(['guest', 'throttle:6,1'])
            ->name('.email');

        Route::get('/reset-password/{token}', [NewPasswordController::class, 'create'])
            ->middleware(['guest'])
            ->name('.reset');

        Route::post('/reset-password', [NewPasswordController::class, 'store'])
            ->middleware(['guest', 'throttle:6,1'])
            ->name('.update');
    });

// Two-Factor Authentication
Route::name('two-factor')
    ->group(function () {
        Route::get('/two-factor-challenge', [TwoFactorAuthenticatedSessionController::class, 'create'])
            ->middleware(['guest'])
            ->name('.sign-in');

        Route::post('/two-factor-challenge', [TwoFactorAuthenticatedSessionController::class, 'store'])
            ->middleware(['guest', 'throttle:6,1'])
            ->name('.update');

        Route::post('/user/two-factor-authentication', [TwoFactorAuthenticationController::class, 'store'])
            ->middleware(['auth', 'password.confirm'])
            ->name('.two-factor-authentication.store');

        Route::post('/user/confirmed-two-factor-authentication', [ConfirmedTwoFactorAuthenticationController::class, 'store'])
            ->middleware(['auth', 'password.confirm'])
            ->name('.two-factor-authentication.confirm');

        Route::delete('/user/two-factor-authentication', [TwoFactorAuthenticationController::class, 'destroy'])
            ->middleware(['auth', 'password.confirm'])
            ->name('.two-factor-authentication.remove');

        Route::get('/user/two-factor-qr-code', [TwoFactorQrCodeController::class, 'show'])
            ->middleware(['auth', 'password.confirm'])
            ->name('.two-factor-authentication.qr-code');

        Route::get('/user/two-factor-secret-key', [TwoFactorSecretKeyController::class, 'show'])
            ->middleware(['auth', 'password.confirm'])
            ->name('.two-factor-authentication.secret-key');

        Route::get('/user/two-factor-recovery-codes', [RecoveryCodeController::class, 'index'])
            ->middleware(['auth', 'password.confirm'])
            ->name('.two-factor-authentication.recovery-codes');

        Route::post('/user/two-factor-recovery-codes', [RecoveryCodeController::class, 'store'])
            ->middleware(['auth', 'password.confirm'])
            ->name('.two-factor-authentication.recovery-codes.store');
    });
