<?php
// Gapp v3



use Illuminate\Support\Facades\Route;
use Modules\PkgRealisationProjets\Controllers\AffectationProjetController;

// Routes de gestion de l'entité AffectationProjet (@gapp-version V3)
Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgRealisationProjets')->group(function () {
        Route::get('affectationProjets/{id}/field/{field}/meta', [AffectationProjetController::class, 'fieldMeta'])
            ->name('affectationProjets.field.meta');
        Route::patch('affectationProjets/{id}/inline', [AffectationProjetController::class, 'patchInline'])
            ->name('affectationProjets.patchInline');

        Route::get('affectationProjets/getData', [AffectationProjetController::class, 'getData'])
            ->name('affectationProjets.getData');

        Route::post('affectationProjets/bulk-delete', [AffectationProjetController::class, 'bulkDelete'])
            ->name('affectationProjets.bulkDelete');
        Route::post('affectationProjets/bulk-update', [AffectationProjetController::class, 'bulkUpdate'])
            ->name('affectationProjets.bulkUpdate');
        Route::post('affectationProjets/data-calcul', [AffectationProjetController::class, 'dataCalcul'])
            ->name('affectationProjets.dataCalcul');
        Route::post('affectationProjets/update-attributes', [AffectationProjetController::class, 'updateAttributes'])
            ->name('affectationProjets.updateAttributes');

        Route::resource('affectationProjets', AffectationProjetController::class)
            ->parameters(['affectationProjets' => 'affectationProjet']);

        Route::prefix('data')->group(function () {
            Route::post('affectationProjets/import', [AffectationProjetController::class, 'import'])
                ->name('affectationProjets.import');
            Route::get('affectationProjets/export/{format}', [AffectationProjetController::class, 'export'])
                ->where('format', 'csv|xlsx')
                ->name('affectationProjets.export');
        });

        Route::get('affectationProjets/exportPV/{id}', [AffectationProjetController::class, 'exportPV'])
            ->name('affectationProjets.exportPV');
    });
});
