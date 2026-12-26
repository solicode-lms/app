<?php
// Gapp v3



use Illuminate\Support\Facades\Route;
use Modules\PkgNotification\Controllers\NotificationController;

// Routes de gestion de l'entité Notification (@gapp-version V3)
Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgNotification')->group(function () {
        Route::get('notifications/{id}/field/{field}/meta', [NotificationController::class, 'fieldMeta'])
            ->name('notifications.field.meta');
        Route::patch('notifications/{id}/inline', [NotificationController::class, 'patchInline'])
            ->name('notifications.patchInline');

        Route::get('notifications/markAllAsRead', [NotificationController::class, 'markAllAsRead'])
            ->name('notifications.markAllAsRead');
        Route::get('notifications/getData', [NotificationController::class, 'getData'])
            ->name('notifications.getData');

        Route::post('notifications/bulk-delete', [NotificationController::class, 'bulkDelete'])
            ->name('notifications.bulkDelete');
        Route::post('notifications/bulk-update', [NotificationController::class, 'bulkUpdate'])
            ->name('notifications.bulkUpdate');
        Route::post('notifications/data-calcul', [NotificationController::class, 'dataCalcul'])
            ->name('notifications.dataCalcul');
        Route::post('notifications/update-attributes', [NotificationController::class, 'updateAttributes'])
            ->name('notifications.updateAttributes');

        Route::resource('notifications', NotificationController::class)
            ->parameters(['notifications' => 'notification']);

        Route::prefix('data')->group(function () {
            Route::post('notifications/import', [NotificationController::class, 'import'])
                ->name('notifications.import');
            Route::get('notifications/export/{format}', [NotificationController::class, 'export'])
                ->where('format', 'csv|xlsx')
                ->name('notifications.export');
        });
    });
});
