<?php
// Gapp v3



use Illuminate\Support\Facades\Route;
use Modules\PkgNotification\Controllers\DiscussionMessageController;

// Routes de gestion de l'entité DiscussionMessage (@gapp-version V3)
Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgNotification')->group(function () {
        Route::get('discussionMessages/{id}/field/{field}/meta', [DiscussionMessageController::class, 'fieldMeta'])
            ->name('discussionMessages.field.meta');
        Route::patch('discussionMessages/{id}/inline', [DiscussionMessageController::class, 'patchInline'])
            ->name('discussionMessages.patchInline');

        Route::get('discussionMessages/getData', [DiscussionMessageController::class, 'getData'])
            ->name('discussionMessages.getData');

        Route::post('discussionMessages/bulk-delete', [DiscussionMessageController::class, 'bulkDelete'])
            ->name('discussionMessages.bulkDelete');
        Route::post('discussionMessages/bulk-update', [DiscussionMessageController::class, 'bulkUpdate'])
            ->name('discussionMessages.bulkUpdate');
        Route::post('discussionMessages/data-calcul', [DiscussionMessageController::class, 'dataCalcul'])
            ->name('discussionMessages.dataCalcul');
        Route::post('discussionMessages/update-attributes', [DiscussionMessageController::class, 'updateAttributes'])
            ->name('discussionMessages.updateAttributes');

        Route::resource('discussionMessages', DiscussionMessageController::class)
            ->parameters(['discussionMessages' => 'discussionMessage']);

        Route::prefix('data')->group(function () {
            Route::post('discussionMessages/import', [DiscussionMessageController::class, 'import'])
                ->name('discussionMessages.import');
            Route::get('discussionMessages/export/{format}', [DiscussionMessageController::class, 'export'])
                ->where('format', 'csv|xlsx')
                ->name('discussionMessages.export');
        });
    });
});
