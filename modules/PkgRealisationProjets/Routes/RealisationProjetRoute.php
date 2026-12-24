<?php
// Gapp v3



use Illuminate\Support\Facades\Route;
use Modules\PkgRealisationProjets\Controllers\RealisationProjetController;

// Routes de gestion de l'entité RealisationProjet (@gapp-version V3)
Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgRealisationProjets')->group(function () {
        Route::get('realisationProjets/{id}/field/{field}/meta', [RealisationProjetController::class, 'fieldMeta'])
            ->name('realisationProjets.field.meta');
        Route::patch('realisationProjets/{id}/inline', [RealisationProjetController::class, 'patchInline'])
            ->name('realisationProjets.patchInline');

        Route::get('realisationProjets/getData', [RealisationProjetController::class, 'getData'])
            ->name('realisationProjets.getData');

        Route::post('realisationProjets/bulk-delete', [RealisationProjetController::class, 'bulkDelete'])
            ->name('realisationProjets.bulkDelete');
        Route::post('realisationProjets/bulk-update', [RealisationProjetController::class, 'bulkUpdate'])
            ->name('realisationProjets.bulkUpdate');
        Route::post('realisationProjets/data-calcul', [RealisationProjetController::class, 'dataCalcul'])
            ->name('realisationProjets.dataCalcul');
        Route::post('realisationProjets/update-attributes', [RealisationProjetController::class, 'updateAttributes'])
            ->name('realisationProjets.updateAttributes');

        Route::resource('realisationProjets', RealisationProjetController::class)
            ->parameters(['realisationProjets' => 'realisationProjet']);

        Route::prefix('data')->group(function () {
            Route::post('realisationProjets/import', [RealisationProjetController::class, 'import'])
                ->name('realisationProjets.import');
            Route::get('realisationProjets/export/{format}', [RealisationProjetController::class, 'export'])
                ->where('format', 'csv|xlsx')
                ->name('realisationProjets.export');
        });
    });
});
