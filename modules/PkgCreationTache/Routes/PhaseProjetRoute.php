<?php
// Gapp v3



use Illuminate\Support\Facades\Route;
use Modules\PkgCreationTache\Controllers\PhaseProjetController;

// Routes de gestion de l'entité PhaseProjet (@gapp-version V3)
Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgCreationTache')->group(function () {
        Route::get('phaseProjets/{id}/field/{field}/meta', [PhaseProjetController::class, 'fieldMeta'])
            ->name('phaseProjets.field.meta');
        Route::patch('phaseProjets/{id}/inline', [PhaseProjetController::class, 'patchInline'])
            ->name('phaseProjets.patchInline');

        Route::get('phaseProjets/getData', [PhaseProjetController::class, 'getData'])
            ->name('phaseProjets.getData');

        Route::post('phaseProjets/bulk-delete', [PhaseProjetController::class, 'bulkDelete'])
            ->name('phaseProjets.bulkDelete');
        Route::post('phaseProjets/bulk-update', [PhaseProjetController::class, 'bulkUpdate'])
            ->name('phaseProjets.bulkUpdate');
        Route::post('phaseProjets/data-calcul', [PhaseProjetController::class, 'dataCalcul'])
            ->name('phaseProjets.dataCalcul');
        Route::post('phaseProjets/update-attributes', [PhaseProjetController::class, 'updateAttributes'])
            ->name('phaseProjets.updateAttributes');

        Route::resource('phaseProjets', PhaseProjetController::class)
            ->parameters(['phaseProjets' => 'phaseProjet']);

        Route::prefix('data')->group(function () {
            Route::post('phaseProjets/import', [PhaseProjetController::class, 'import'])
                ->name('phaseProjets.import');
            Route::get('phaseProjets/export/{format}', [PhaseProjetController::class, 'export'])
                ->where('format', 'csv|xlsx')
                ->name('phaseProjets.export');
        });
    });
});
