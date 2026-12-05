<?php
// Gapp v3



use Illuminate\Support\Facades\Route;
use Modules\PkgFormation\Controllers\AnneeFormationController;

// Routes de gestion de l'entité AnneeFormation (@gapp-version V3)
Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgFormation')->group(function () {
        Route::get('anneeFormations/{id}/field/{field}/meta', [AnneeFormationController::class, 'fieldMeta'])
            ->name('anneeFormations.field.meta');
        Route::patch('anneeFormations/{id}/inline', [AnneeFormationController::class, 'patchInline'])
            ->name('anneeFormations.patchInline');

        Route::get('anneeFormations/getData', [AnneeFormationController::class, 'getData'])
            ->name('anneeFormations.getData');

        Route::post('anneeFormations/bulk-delete', [AnneeFormationController::class, 'bulkDelete'])
            ->name('anneeFormations.bulkDelete');
        Route::post('anneeFormations/bulk-update', [AnneeFormationController::class, 'bulkUpdate'])
            ->name('anneeFormations.bulkUpdate');
        Route::post('anneeFormations/data-calcul', [AnneeFormationController::class, 'dataCalcul'])
            ->name('anneeFormations.dataCalcul');
        Route::post('anneeFormations/update-attributes', [AnneeFormationController::class, 'updateAttributes'])
            ->name('anneeFormations.updateAttributes');

        Route::resource('anneeFormations', AnneeFormationController::class)
            ->parameters(['anneeFormations' => 'anneeFormation']);

        Route::prefix('data')->group(function () {
            Route::post('anneeFormations/import', [AnneeFormationController::class, 'import'])
                ->name('anneeFormations.import');
            Route::get('anneeFormations/export/{format}', [AnneeFormationController::class, 'export'])
                ->where('format', 'csv|xlsx')
                ->name('anneeFormations.export');
        });
    });
});
