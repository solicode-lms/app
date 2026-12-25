<?php
// Gapp v3



use Illuminate\Support\Facades\Route;
use Modules\PkgRealisationTache\Controllers\RevisionTacheController;

// Routes de gestion de l'entité RevisionTache (@gapp-version V3)
Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgRealisationTache')->group(function () {
        Route::get('revisionTaches/{id}/field/{field}/meta', [RevisionTacheController::class, 'fieldMeta'])
            ->name('revisionTaches.field.meta');
        Route::patch('revisionTaches/{id}/inline', [RevisionTacheController::class, 'patchInline'])
            ->name('revisionTaches.patchInline');

        Route::get('revisionTaches/getData', [RevisionTacheController::class, 'getData'])
            ->name('revisionTaches.getData');

        Route::post('revisionTaches/bulk-delete', [RevisionTacheController::class, 'bulkDelete'])
            ->name('revisionTaches.bulkDelete');
        Route::post('revisionTaches/bulk-update', [RevisionTacheController::class, 'bulkUpdate'])
            ->name('revisionTaches.bulkUpdate');
        Route::post('revisionTaches/data-calcul', [RevisionTacheController::class, 'dataCalcul'])
            ->name('revisionTaches.dataCalcul');
        Route::post('revisionTaches/update-attributes', [RevisionTacheController::class, 'updateAttributes'])
            ->name('revisionTaches.updateAttributes');

        Route::resource('revisionTaches', RevisionTacheController::class)
            ->parameters(['revisionTaches' => 'revisionTache']);

        Route::prefix('data')->group(function () {
            Route::post('revisionTaches/import', [RevisionTacheController::class, 'import'])
                ->name('revisionTaches.import');
            Route::get('revisionTaches/export/{format}', [RevisionTacheController::class, 'export'])
                ->where('format', 'csv|xlsx')
                ->name('revisionTaches.export');
        });
    });
});
