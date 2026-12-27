<?php

use App\Http\Controllers\Web\NotificationController;

Route::prefix('/notifications')
    ->name('notifications')
    ->middleware('auth')
    ->group(function () {
        Route::get('/', [NotificationController::class, 'index'])
            ->withoutMiddleware('auth')
            ->name('.index');

        Route::get('/unread', function () {
            return ['hasUnread' => auth()->user()->unreadNotifications()->exists()];
        })
            ->name('.unread');

        Route::get('/{notification}/banner', [NotificationController::class, 'banner'])
            ->name('.banner');
    });
