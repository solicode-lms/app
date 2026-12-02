<?php
// Ce fichier est maintenu par ESSARRAJ Fouad



use Illuminate\Support\Facades\Route;
use Modules\PkgAbsences\Controllers\SeanceFormationController;

// routes for seanceFormation management
Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgAbsences')->group(function () {

        // Edition inline
        Route::get('seanceFormations/{id}/field/{field}/meta', [SeanceFormationController::class, 'fieldMeta'])
            ->name('seanceFormations.field.meta');
        Route::patch('seanceFormations/{id}/inline', [SeanceFormationController::class, 'patchInline'])
            ->name('seanceFormations.patchInline');

        Route::get('seanceFormations/getData', [SeanceFormationController::class, 'getData'])->name('seanceFormations.getData');
        // ✅ Route JSON
        Route::get('seanceFormations/json/{id}', [SeanceFormationController::class, 'getSeanceFormation'])
            ->name('seanceFormations.getById');
        // bulk - edit and delete
        Route::post('seanceFormations/bulk-delete', [SeanceFormationController::class, 'bulkDelete'])
        ->name('seanceFormations.bulkDelete');
        Route::get('seanceFormations/bulk-edit', [SeanceFormationController::class, 'bulkEditForm'])
        ->name('seanceFormations.bulkEdit');
        Route::post('seanceFormations/bulk-update', [SeanceFormationController::class, 'bulkUpdate'])
        ->name('seanceFormations.bulkUpdate');

        Route::resource('seanceFormations', SeanceFormationController::class)
            ->parameters(['seanceFormations' => 'seanceFormation']);
        // Routes supplémentaires avec préfixe
        Route::prefix('data')->group(function () {
            Route::post('seanceFormations/import', [SeanceFormationController::class, 'import'])->name('seanceFormations.import');
            Route::get('seanceFormations/export/{format}', [SeanceFormationController::class, 'export'])
            ->where('format', 'csv|xlsx')
            ->name('seanceFormations.export');

        });

        Route::post('seanceFormations/data-calcul', [SeanceFormationController::class, 'dataCalcul'])->name('seanceFormations.dataCalcul');
        Route::post('seanceFormations/update-attributes', [SeanceFormationController::class, 'updateAttributes'])->name('seanceFormations.updateAttributes');

    

    });
});
