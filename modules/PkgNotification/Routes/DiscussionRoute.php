<?php
// Gapp v3



use Illuminate\Support\Facades\Route;
use Modules\PkgNotification\Controllers\DiscussionController;

// Routes de gestion de l'entité Discussion (@gapp-version V3)
Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgNotification')->group(function () {
        Route::get('discussions/{id}/field/{field}/meta', [DiscussionController::class, 'fieldMeta'])
            ->name('discussions.field.meta');
        Route::patch('discussions/{id}/inline', [DiscussionController::class, 'patchInline'])
            ->name('discussions.patchInline');

        Route::get('discussions/getData', [DiscussionController::class, 'getData'])
            ->name('discussions.getData');

        Route::post('discussions/bulk-delete', [DiscussionController::class, 'bulkDelete'])
            ->name('discussions.bulkDelete');
        Route::post('discussions/bulk-update', [DiscussionController::class, 'bulkUpdate'])
            ->name('discussions.bulkUpdate');
        Route::post('discussions/data-calcul', [DiscussionController::class, 'dataCalcul'])
            ->name('discussions.dataCalcul');
        Route::post('discussions/update-attributes', [DiscussionController::class, 'updateAttributes'])
            ->name('discussions.updateAttributes');

        Route::resource('discussions', DiscussionController::class)
            ->parameters(['discussions' => 'discussion']);

        Route::prefix('data')->group(function () {
            Route::post('discussions/import', [DiscussionController::class, 'import'])
                ->name('discussions.import');
            Route::get('discussions/export/{format}', [DiscussionController::class, 'export'])
                ->where('format', 'csv|xlsx')
                ->name('discussions.export');
        });
    });
});
