<?php
// Gapp v3



use Illuminate\Support\Facades\Route;
use Modules\PkgRealisationTache\Controllers\EtatRealisationTacheController;

// Routes de gestion de l'entité EtatRealisationTache (@gapp-version V3)
Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgRealisationTache')->group(function () {
        Route::get('etatRealisationTaches/{id}/field/{field}/meta', [EtatRealisationTacheController::class, 'fieldMeta'])
            ->name('etatRealisationTaches.field.meta');
        Route::patch('etatRealisationTaches/{id}/inline', [EtatRealisationTacheController::class, 'patchInline'])
            ->name('etatRealisationTaches.patchInline');

        Route::get('etatRealisationTaches/getData', [EtatRealisationTacheController::class, 'getData'])
            ->name('etatRealisationTaches.getData');

        Route::post('etatRealisationTaches/bulk-delete', [EtatRealisationTacheController::class, 'bulkDelete'])
            ->name('etatRealisationTaches.bulkDelete');
        Route::post('etatRealisationTaches/bulk-update', [EtatRealisationTacheController::class, 'bulkUpdate'])
            ->name('etatRealisationTaches.bulkUpdate');
        Route::post('etatRealisationTaches/data-calcul', [EtatRealisationTacheController::class, 'dataCalcul'])
            ->name('etatRealisationTaches.dataCalcul');
        Route::post('etatRealisationTaches/update-attributes', [EtatRealisationTacheController::class, 'updateAttributes'])
            ->name('etatRealisationTaches.updateAttributes');

        Route::resource('etatRealisationTaches', EtatRealisationTacheController::class)
            ->parameters(['etatRealisationTaches' => 'etatRealisationTache']);

        Route::prefix('data')->group(function () {
            Route::post('etatRealisationTaches/import', [EtatRealisationTacheController::class, 'import'])
                ->name('etatRealisationTaches.import');
            Route::get('etatRealisationTaches/export/{format}', [EtatRealisationTacheController::class, 'export'])
                ->where('format', 'csv|xlsx')
                ->name('etatRealisationTaches.export');
        });
    });
});
