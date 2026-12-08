<?php
// Gapp v3



use Illuminate\Support\Facades\Route;
use Modules\PkgWidgets\Controllers\SnapshotIndicateurRechercheController;

// Routes de gestion de l'entité SnapshotIndicateurRecherche (@gapp-version V3)
Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgWidgets')->group(function () {
        Route::get('snapshotIndicateurRecherches/{id}/field/{field}/meta', [SnapshotIndicateurRechercheController::class, 'fieldMeta'])
            ->name('snapshotIndicateurRecherches.field.meta');
        Route::patch('snapshotIndicateurRecherches/{id}/inline', [SnapshotIndicateurRechercheController::class, 'patchInline'])
            ->name('snapshotIndicateurRecherches.patchInline');

        Route::get('snapshotIndicateurRecherches/getData', [SnapshotIndicateurRechercheController::class, 'getData'])
            ->name('snapshotIndicateurRecherches.getData');

        Route::post('snapshotIndicateurRecherches/bulk-delete', [SnapshotIndicateurRechercheController::class, 'bulkDelete'])
            ->name('snapshotIndicateurRecherches.bulkDelete');
        Route::post('snapshotIndicateurRecherches/bulk-update', [SnapshotIndicateurRechercheController::class, 'bulkUpdate'])
            ->name('snapshotIndicateurRecherches.bulkUpdate');
        Route::post('snapshotIndicateurRecherches/data-calcul', [SnapshotIndicateurRechercheController::class, 'dataCalcul'])
            ->name('snapshotIndicateurRecherches.dataCalcul');
        Route::post('snapshotIndicateurRecherches/update-attributes', [SnapshotIndicateurRechercheController::class, 'updateAttributes'])
            ->name('snapshotIndicateurRecherches.updateAttributes');

        Route::resource('snapshotIndicateurRecherches', SnapshotIndicateurRechercheController::class)
            ->parameters(['snapshotIndicateurRecherches' => 'snapshotIndicateurRecherche']);

        Route::prefix('data')->group(function () {
            Route::post('snapshotIndicateurRecherches/import', [SnapshotIndicateurRechercheController::class, 'import'])
                ->name('snapshotIndicateurRecherches.import');
            Route::get('snapshotIndicateurRecherches/export/{format}', [SnapshotIndicateurRechercheController::class, 'export'])
                ->where('format', 'csv|xlsx')
                ->name('snapshotIndicateurRecherches.export');
        });
    });
});
