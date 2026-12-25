<?php
// Gapp v3



use Illuminate\Support\Facades\Route;
use Modules\PkgRealisationTache\Controllers\RealisationTacheController;

// Routes de gestion de l'entité RealisationTache (@gapp-version V3)
Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgRealisationTache')->group(function () {
        Route::get('realisationTaches/{id}/field/{field}/meta', [RealisationTacheController::class, 'fieldMeta'])
            ->name('realisationTaches.field.meta');
        Route::patch('realisationTaches/{id}/inline', [RealisationTacheController::class, 'patchInline'])
            ->name('realisationTaches.patchInline');

        Route::get('realisationTaches/getData', [RealisationTacheController::class, 'getData'])
            ->name('realisationTaches.getData');

        Route::post('realisationTaches/bulk-delete', [RealisationTacheController::class, 'bulkDelete'])
            ->name('realisationTaches.bulkDelete');
        Route::post('realisationTaches/bulk-update', [RealisationTacheController::class, 'bulkUpdate'])
            ->name('realisationTaches.bulkUpdate');
        Route::post('realisationTaches/data-calcul', [RealisationTacheController::class, 'dataCalcul'])
            ->name('realisationTaches.dataCalcul');
        Route::post('realisationTaches/update-attributes', [RealisationTacheController::class, 'updateAttributes'])
            ->name('realisationTaches.updateAttributes');

        Route::resource('realisationTaches', RealisationTacheController::class)
            ->parameters(['realisationTaches' => 'realisationTache']);

        Route::prefix('data')->group(function () {
            Route::post('realisationTaches/import', [RealisationTacheController::class, 'import'])
                ->name('realisationTaches.import');
            Route::get('realisationTaches/export/{format}', [RealisationTacheController::class, 'export'])
                ->where('format', 'csv|xlsx')
                ->name('realisationTaches.export');
        });
    });
});
