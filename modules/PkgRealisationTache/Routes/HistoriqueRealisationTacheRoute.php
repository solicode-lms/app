<?php
// Gapp v3



use Illuminate\Support\Facades\Route;
use Modules\PkgRealisationTache\Controllers\HistoriqueRealisationTacheController;

// Routes de gestion de l'entité HistoriqueRealisationTache (@gapp-version V3)
Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgRealisationTache')->group(function () {
        Route::get('historiqueRealisationTaches/{id}/field/{field}/meta', [HistoriqueRealisationTacheController::class, 'fieldMeta'])
            ->name('historiqueRealisationTaches.field.meta');
        Route::patch('historiqueRealisationTaches/{id}/inline', [HistoriqueRealisationTacheController::class, 'patchInline'])
            ->name('historiqueRealisationTaches.patchInline');

        Route::get('historiqueRealisationTaches/getData', [HistoriqueRealisationTacheController::class, 'getData'])
            ->name('historiqueRealisationTaches.getData');

        Route::post('historiqueRealisationTaches/bulk-delete', [HistoriqueRealisationTacheController::class, 'bulkDelete'])
            ->name('historiqueRealisationTaches.bulkDelete');
        Route::post('historiqueRealisationTaches/bulk-update', [HistoriqueRealisationTacheController::class, 'bulkUpdate'])
            ->name('historiqueRealisationTaches.bulkUpdate');
        Route::post('historiqueRealisationTaches/data-calcul', [HistoriqueRealisationTacheController::class, 'dataCalcul'])
            ->name('historiqueRealisationTaches.dataCalcul');
        Route::post('historiqueRealisationTaches/update-attributes', [HistoriqueRealisationTacheController::class, 'updateAttributes'])
            ->name('historiqueRealisationTaches.updateAttributes');

        Route::resource('historiqueRealisationTaches', HistoriqueRealisationTacheController::class)
            ->parameters(['historiqueRealisationTaches' => 'historiqueRealisationTache']);

        Route::prefix('data')->group(function () {
            Route::post('historiqueRealisationTaches/import', [HistoriqueRealisationTacheController::class, 'import'])
                ->name('historiqueRealisationTaches.import');
            Route::get('historiqueRealisationTaches/export/{format}', [HistoriqueRealisationTacheController::class, 'export'])
                ->where('format', 'csv|xlsx')
                ->name('historiqueRealisationTaches.export');
        });
    });
});
