<?php
// Gapp v3



use Illuminate\Support\Facades\Route;
use Modules\PkgCreationProjet\Controllers\EquipeProjetController;

// Routes de gestion de l'entité EquipeProjet (@gapp-version V3)
Route::middleware('auth')->group(function () {
    Route::prefix('/admin/PkgCreationProjet')->group(function () {
        Route::get('equipeProjets/{id}/field/{field}/meta', [EquipeProjetController::class, 'fieldMeta'])
            ->name('equipeProjets.field.meta');
        Route::patch('equipeProjets/{id}/inline', [EquipeProjetController::class, 'patchInline'])
            ->name('equipeProjets.patchInline');

        Route::get('equipeProjets/getData', [EquipeProjetController::class, 'getData'])
            ->name('equipeProjets.getData');

        Route::post('equipeProjets/bulk-delete', [EquipeProjetController::class, 'bulkDelete'])
            ->name('equipeProjets.bulkDelete');
        Route::post('equipeProjets/bulk-update', [EquipeProjetController::class, 'bulkUpdate'])
            ->name('equipeProjets.bulkUpdate');
        Route::post('equipeProjets/data-calcul', [EquipeProjetController::class, 'dataCalcul'])
            ->name('equipeProjets.dataCalcul');
        Route::post('equipeProjets/update-attributes', [EquipeProjetController::class, 'updateAttributes'])
            ->name('equipeProjets.updateAttributes');

        Route::resource('equipeProjets', EquipeProjetController::class)
            ->parameters(['equipeProjets' => 'equipeProjet']);

        Route::prefix('data')->group(function () {
            Route::post('equipeProjets/import', [EquipeProjetController::class, 'import'])
                ->name('equipeProjets.import');
            Route::get('equipeProjets/export/{format}', [EquipeProjetController::class, 'export'])
                ->where('format', 'csv|xlsx')
                ->name('equipeProjets.export');
        });
    });
});
