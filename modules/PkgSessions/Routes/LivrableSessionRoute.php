<?php
// Gapp v3



use Illuminate\Support\Facades\Route;
use Modules\PkgSessions\Controllers\LivrableSessionController;

// Routes de gestion de l'entité LivrableSession (@gapp-version V3)
Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgSessions')->group(function () {
        Route::get('livrableSessions/{id}/field/{field}/meta', [LivrableSessionController::class, 'fieldMeta'])
            ->name('livrableSessions.field.meta');
        Route::patch('livrableSessions/{id}/inline', [LivrableSessionController::class, 'patchInline'])
            ->name('livrableSessions.patchInline');

        Route::get('livrableSessions/getData', [LivrableSessionController::class, 'getData'])
            ->name('livrableSessions.getData');

        Route::post('livrableSessions/bulk-delete', [LivrableSessionController::class, 'bulkDelete'])
            ->name('livrableSessions.bulkDelete');
        Route::post('livrableSessions/bulk-update', [LivrableSessionController::class, 'bulkUpdate'])
            ->name('livrableSessions.bulkUpdate');
        Route::post('livrableSessions/data-calcul', [LivrableSessionController::class, 'dataCalcul'])
            ->name('livrableSessions.dataCalcul');
        Route::post('livrableSessions/update-attributes', [LivrableSessionController::class, 'updateAttributes'])
            ->name('livrableSessions.updateAttributes');

        Route::resource('livrableSessions', LivrableSessionController::class)
            ->parameters(['livrableSessions' => 'livrableSession']);

        Route::prefix('data')->group(function () {
            Route::post('livrableSessions/import', [LivrableSessionController::class, 'import'])
                ->name('livrableSessions.import');
            Route::get('livrableSessions/export/{format}', [LivrableSessionController::class, 'export'])
                ->where('format', 'csv|xlsx')
                ->name('livrableSessions.export');
        });
    });
});
