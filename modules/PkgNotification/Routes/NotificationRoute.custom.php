<?php

use Illuminate\Support\Facades\Route;
use Modules\PkgNotification\Controllers\NotificationController;

Route::middleware('auth')
    ->prefix('/admin/PkgNotification')
    ->group(function () {
        Route::get('notifications/getUserNotifications', [NotificationController::class, 'getUserNotifications'])
            ->name('notifications.getUserNotifications');
        Route::post('notifications/{id}/mark-as-read', [NotificationController::class, 'markAsRead'])
            ->whereNumber('id')
            ->name('notifications.markAsRead');
        Route::post('notifications/sound-preference', [NotificationController::class, 'updateSoundPreference'])
            ->name('notifications.soundPreference');
    });