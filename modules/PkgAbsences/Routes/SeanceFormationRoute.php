<?php
// Gapp v3



use Illuminate\Support\Facades\Route;
use Modules\PkgAbsences\Controllers\SeanceFormationController;

// Routes de gestion de l'entité SeanceFormation (@gapp-version V3)
Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgAbsences')->group(function () {
        Route::get('seanceFormations/{id}/field/{field}/meta', [SeanceFormationController::class, 'fieldMeta'])
            ->name('seanceFormations.field.meta');
        Route::patch('seanceFormations/{id}/inline', [SeanceFormationController::class, 'patchInline'])
            ->name('seanceFormations.patchInline');

        Route::get('seanceFormations/getData', [SeanceFormationController::class, 'getData'])
            ->name('seanceFormations.getData');

        Route::post('seanceFormations/bulk-delete', [SeanceFormationController::class, 'bulkDelete'])
            ->name('seanceFormations.bulkDelete');
        Route::post('seanceFormations/bulk-update', [SeanceFormationController::class, 'bulkUpdate'])
            ->name('seanceFormations.bulkUpdate');
        Route::post('seanceFormations/data-calcul', [SeanceFormationController::class, 'dataCalcul'])
            ->name('seanceFormations.dataCalcul');
        Route::post('seanceFormations/update-attributes', [SeanceFormationController::class, 'updateAttributes'])
            ->name('seanceFormations.updateAttributes');

        Route::resource('seanceFormations', SeanceFormationController::class)
            ->parameters(['seanceFormations' => 'seanceFormation']);

        Route::prefix('data')->group(function () {
            Route::post('seanceFormations/import', [SeanceFormationController::class, 'import'])
                ->name('seanceFormations.import');
            Route::get('seanceFormations/export/{format}', [SeanceFormationController::class, 'export'])
                ->where('format', 'csv|xlsx')
                ->name('seanceFormations.export');
        });
    });
});
