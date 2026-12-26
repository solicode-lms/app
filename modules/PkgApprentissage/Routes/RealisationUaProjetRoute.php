<?php
// Gapp v3



use Illuminate\Support\Facades\Route;
use Modules\PkgApprentissage\Controllers\RealisationUaProjetController;

// Routes de gestion de l'entité RealisationUaProjet (@gapp-version V3)
Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgApprentissage')->group(function () {
        Route::get('realisationUaProjets/{id}/field/{field}/meta', [RealisationUaProjetController::class, 'fieldMeta'])
            ->name('realisationUaProjets.field.meta');
        Route::patch('realisationUaProjets/{id}/inline', [RealisationUaProjetController::class, 'patchInline'])
            ->name('realisationUaProjets.patchInline');

        Route::get('realisationUaProjets/getData', [RealisationUaProjetController::class, 'getData'])
            ->name('realisationUaProjets.getData');

        Route::post('realisationUaProjets/bulk-delete', [RealisationUaProjetController::class, 'bulkDelete'])
            ->name('realisationUaProjets.bulkDelete');
        Route::post('realisationUaProjets/bulk-update', [RealisationUaProjetController::class, 'bulkUpdate'])
            ->name('realisationUaProjets.bulkUpdate');
        Route::post('realisationUaProjets/data-calcul', [RealisationUaProjetController::class, 'dataCalcul'])
            ->name('realisationUaProjets.dataCalcul');
        Route::post('realisationUaProjets/update-attributes', [RealisationUaProjetController::class, 'updateAttributes'])
            ->name('realisationUaProjets.updateAttributes');

        Route::resource('realisationUaProjets', RealisationUaProjetController::class)
            ->parameters(['realisationUaProjets' => 'realisationUaProjet']);

        Route::prefix('data')->group(function () {
            Route::post('realisationUaProjets/import', [RealisationUaProjetController::class, 'import'])
                ->name('realisationUaProjets.import');
            Route::get('realisationUaProjets/export/{format}', [RealisationUaProjetController::class, 'export'])
                ->where('format', 'csv|xlsx')
                ->name('realisationUaProjets.export');
        });
    });
});
