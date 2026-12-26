<?php
// Gapp v3



use Illuminate\Support\Facades\Route;
use Modules\PkgQcm\Controllers\AffectationQcmProjetController;

// Routes de gestion de l'entité AffectationQcmProjet (@gapp-version V3)
Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgQcm')->group(function () {
        Route::get('affectationQcmProjets/{id}/field/{field}/meta', [AffectationQcmProjetController::class, 'fieldMeta'])
            ->name('affectationQcmProjets.field.meta');
        Route::patch('affectationQcmProjets/{id}/inline', [AffectationQcmProjetController::class, 'patchInline'])
            ->name('affectationQcmProjets.patchInline');

        Route::get('affectationQcmProjets/getData', [AffectationQcmProjetController::class, 'getData'])
            ->name('affectationQcmProjets.getData');

        Route::post('affectationQcmProjets/bulk-delete', [AffectationQcmProjetController::class, 'bulkDelete'])
            ->name('affectationQcmProjets.bulkDelete');
        Route::post('affectationQcmProjets/bulk-update', [AffectationQcmProjetController::class, 'bulkUpdate'])
            ->name('affectationQcmProjets.bulkUpdate');
        Route::post('affectationQcmProjets/data-calcul', [AffectationQcmProjetController::class, 'dataCalcul'])
            ->name('affectationQcmProjets.dataCalcul');
        Route::post('affectationQcmProjets/update-attributes', [AffectationQcmProjetController::class, 'updateAttributes'])
            ->name('affectationQcmProjets.updateAttributes');

        Route::resource('affectationQcmProjets', AffectationQcmProjetController::class)
            ->parameters(['affectationQcmProjets' => 'affectationQcmProjet']);

        Route::prefix('data')->group(function () {
            Route::post('affectationQcmProjets/import', [AffectationQcmProjetController::class, 'import'])
                ->name('affectationQcmProjets.import');
            Route::get('affectationQcmProjets/export/{format}', [AffectationQcmProjetController::class, 'export'])
                ->where('format', 'csv|xlsx')
                ->name('affectationQcmProjets.export');
        });
    });
});
